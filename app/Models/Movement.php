<?php

namespace App\Models;

use Ppci\Libraries\PpciException;
use Ppci\Models\Log;
use Ppci\Models\PpciModel;

class Movement extends PpciModel
{


    private $sql = "SELECT m.uid, container_id, movement_type_id, movement_type_name,
					movement_date, storage_location, login, movement_comment,
					o.identifier, o.uid as parent_uid, o.identifier as parent_identifier,
					container_type_id, container_type_name,
					movement_reason_id, movement_reason_name,
                    case when line_in_char = true then chr(line_number + 64) else line_number::text end as line,
                    case when column_in_char = true then chr(column_number + 64) else column_number::text end as column,
                    column_number, line_number,
                    col.collection_id, container_showable
					from movement m
					join movement_type using (movement_type_id)
					left outer join container c using (container_id)
					left outer join object o on (c.uid = o.uid)
					left outer join container_type using (container_type_id)
					left outer join movement_reason using (movement_reason_id)
                    left outer join object so on (so.uid = m.uid)
                    left outer join sample s on (so.uid = s.uid)
                    left outer join collection col on (col.collection_id = s.collection_id)
					";

    private $order = " order by movement_date desc";

    private $where = " where s.uid = :uid:";
    public ObjectClass $object;
    public Borrowing $borrowing;
    public Container $container;
    public Log $log;

    function __construct()
    {
        $this->table = "movement";
        $this->fields = array(
            "movement_id" => array(
                "type" => 1,
                "key" => 1,
                "requis" => 1,
                "defaultValue" => 0
            ),
            "uid" => array(
                "type" => 1,
                "requis" => 1,
                "parentAttrib" => 1
            ),
            "container_id" => array(
                "type" => 1
            ),
            "movement_type_id" => array(
                "type" => 1,
                "requis" => 1
            ),
            "movement_reason_id" => array(
                "type" => 1
            ),
            "movement_date" => array(
                "type" => 3,
                "defaultValue" => "getDateHeure"
            ),
            "login" => array(
                "requis" => 1,
                "defaultValue" => $_SESSION["login"]
            ),
            "storage_location" => array(
                "type" => 0
            ),
            "movement_comment" => array(
                "type" => 0
            ),
            "column_number" => array(
                "type" => 1,
                "requis" => 1,
                "defaultValue" => 1
            ),
            "line_number" => array(
                "type" => 1,
                "requis" => 1,
                "defaultValue" => 1
            )
        );
        $this->log = service("Log");
        parent::__construct();
    }

    /**
     * Retrouve la derniere position connue de l'objet considere
     *
     * @param int $id
     * @return array
     */
    function getLastPosition(int $uid)
    {
        if ($uid > 0) {
            $res = $this->getListeParamAsPrepared($this->sql . $this->where . $this->order . " limit 1", ["uid" => $uid]);
            if ($res["container_showable"] == 0 && !array_key_exists($res["collection_id"], $_SESSION["collections"])) {
                return [];
            } else {
                return $res;
            }
        }
    }

    /**
     * Retourne le dernier emplacement connu pour un objet
     *
     * @param int $id
     * @return array
     */
    function getLastEntry($id)
    {
        if (is_numeric($id) && $id > 0) {
            $data["uid"] = $id;
            $where = $this->where . " and movement_type_id = 1";
            $res = $this->getListeParamAsPrepared($this->sql . $where . $this->order . " limit 1", $data);
            if ($res["container_showable"] == 0 && !array_key_exists($res["collection_id"], $_SESSION["collections"])) {
                return [];
            } else {
                return $res;
            }
        }
    }

    /**
     * Retourne tous les mouvements d'un objet
     *
     * @param int $uid
     * @return array
     */
    function getAllMovements(int $uid, $withDetail = true)
    {
        if ($uid > 0) {
            $where = " where m.uid = :uid:";
            $res = $this->getListeParamAsPrepared($this->sql . $where . $this->order, ["uid" => $uid]);
            if (!$withDetail) {
                foreach ($res as $k => $v) {
                    $res[$k]["parent_uid"] = "";
                    $res[$k]["container_id"] = "";
                    $res[$k]["identifier"] = "";
                    $res[$k]["parent_identifier"] = "";
                    $res[$k]["storage_location"] = "";
                    $res[$k]["column_number"] = "";
                    $res[$k]["line_number"] = "";
                }
            }
            return $res;
        }
    }

    /**
     * Fonction generique permettant de rajouter des mouvements
     *
     * @param int $uid
     * @param string $date
     * @param int $type: 1:entry, 2:exit
     * @param int $container_uid
     * @param string $login
     * @param string $storage_location
     * @param string $comment
     * @param string|int $column_number
     * @param string|int $line_number
     * @return int
     */
    function addMovement(int $uid, $date, int $type, int $container_uid = 0, $login = null, $storage_location = null, $comment = null, $movement_reason_id = null, $column_number = 1, $line_number = 1)
    {
        /*
         * Verifications
         */
        if (!($uid > 0 && is_numeric($uid))) {
            throw new PpciException(sprintf(_("L'UID n'est pas numérique (%s). "), $uid));
        }
        if ($uid == $container_uid) {
            throw new PpciException(_("Création du mouvement impossible : le numéro de l'objet est égal au numéro du contenant. "));
        }
        if (empty($date)) {
            $this->autoFormatDate = false;
            $date = date('Y-m-d H:i:s');
        }
        if ($type != 1 && $type != 2) {
            throw new PpciException(_("Le type de mouvement n'est pas correct. "));
        }
        if (!is_numeric($container_uid) && strlen($container_uid) > 0) {
            throw new PpciException(_("L'UID du contenant n'est pas numérique. "));
        }
        if (empty($login)) {
            if (!empty($_SESSION["login"])) {
                $login = $_SESSION["login"];
            } else {
                throw new PpciException(_("Le login de l'utilisateur n'est pas connu."));
            }
        }
        if ($type == 1) {
            if (!is_numeric($column_number)) {
                $column_number = ord(strtoupper($column_number)) - 64;
            }
            if (!is_numeric($line_number)) {
                $line_number = ord(strtoupper($line_number)) - 64;
            }
            if (!$column_number > 0) {
                $column_number = 1;
            }
            if (!$line_number > 0) {
                $line_number = 1;
            }
            /**
             * Verify if there is a risk of cyclic (a container contains a container which contains the first)
             */
            if ($this->verifyCyclic($uid, $container_uid)) {
                throw new PpciException(_("Le contenant à ranger contient le contenant qui doit le contenir"));
            }
            /*
             * Recherche de container_id a partir de uid
             */
            if (!isset($this->container)) {
                $this->container = new Container;
            }
            /**
             * Verify if the number of line or column is possible
             */
            if ($column_number > 1 || $line_number > 1) {
                if (! $this->container->verifyLineColumn($container_uid, $line_number, $column_number)) {
                    throw new PpciException((_("L'emplacement n'existe pas dans le contenant")));
                }
            }
            /**
             * Verify if the slot is not full
             */
            if ($this->container->isSlotFull($container_uid, $line_number, $column_number, $uid)) {
                if (!isset($this->object)) {
                    $this->object = new ObjectClass;
                }
                $object = $this->object->read($uid);
                throw new PpciException(sprintf(
                    _("L'emplacement en ligne %1s, colonne %2s du contenant UID n° %3s est plein, l'objet %4s - %5s ne pourra pas être rangé ici"),
                    $line_number,
                    $column_number,
                    $container_uid,
                    $uid,
                    $object["identifier"]
                ));
            }
            $container_id = $this->container->getIdFromUid($container_uid);
            if ($container_id > 0) {
                $data["container_id"] = $container_id;
            } else {
                throw new PpciException(sprintf(_("Pas de contenant correspondant à l'UID %s. "), $container_uid));
            }
        }
        $data["uid"] = $uid;
        $data["movement_date"] = $date;
        $data["movement_type_id"] = $type;
        $data["login"] = $login;
        $data["movement_reason_id"] = $movement_reason_id;

        if (!empty($storage_location)) {
            $data["storage_location"] = $storage_location;
        }
        if (!empty($comment)) {
            $data["movement_comment"] = $comment;
        }
        $data["column_number"] = $column_number;
        $data["line_number"] = $line_number;
        $movement_id = $this->ecrire($data);
        /**
         * Set the last movement in object table
         */
        if (!isset($this->object)) {
            $this->object = new ObjectClass;
        }
        $this->object->setLastMovement($uid, $movement_id);
        /**
         * Change the status if it's 6 (lended) and if the movement is an entry
         * disable the borrowing
         */
        if ($data["movement_type_id"] == 1) {
            $dobject = $this->object->lire($uid);
            if ($dobject["object_status_id"] == 6) {
                /**
                 * Add the return date in borrowing
                 */
                if (!isset($this->borrowing)) {
                    $this->borrowing = new Borrowing;
                }
                $this->borrowing->setReturn($uid, array_shift(explode(" ", $data["movement_date"])), $this->object);
                $this->object->setStatus($uid, 1);
            }
        }
        /**
         * generate log event
         */
        $this->log->setLog($_SESSION["login"], "movement-write", $movement_id);
        return $movement_id;
    }

    /**
     * Retourne le nombre de mouvements impliques dans le controleur fourni
     *
     * @param int $id
     */
    function getNbFromContainer($uid)
    {
        $sql = "select count (*) as nombre from container c
				join movement using (container_id)
				where c.uid = :uid:";
        $data["uid"] = $uid;
        $result = $this->lireParamAsPrepared($sql, $data);
        return $result["nombre"];
    }

    /**
     * Retourne les mouvements realises par un login
     * pour la recherche d'anomalies potentielles
     *
     * @param array $values
     * @return array
     */
    function search($values)
    {

        $data = array();
        $sql = "SELECT s.login, s.uid, o.identifier, movement_date, movement_type_id, movement_type_name, storage_location, line_number, column_number, movement_comment,
        case when sample_type_name is not null then sample_type_name else container_type_name end as type_name,
        case when sample_type_name is not null then 'sample' else 'container' end as object_type_name,
        case when line_in_char = true then chr(line_number + 64) else line_number::text end as line,
        case when column_in_char = true then chr(column_number + 64) else column_number::text end as column,
        co.identifier as container_identifier, co.uid as container_uid
        from movement s
        join object o on (o.uid = s.uid)
        join movement_type using (movement_type_id)
        left outer join sample sp on (o.uid = sp.uid)
        left outer join sample_type using (sample_type_id)
        left outer join container c on (c.uid = s.uid)
        left outer join container_type ct on (ct.container_type_id = c.container_type_id)
        left outer join container cc on (s.container_id = cc.container_id)
        left outer join object co on (cc.uid = co.uid)
        where ";
        if (!empty($values["login"])) {
            $login = "%" . strtolower($values["login"]) . "%";
            $sql .= "login like :login: and ";
            $data["login"] = $login;
        }
        $sql .= "movement_date::date between :date_start: and :date_end:
        order by movement_date desc";
        $data["date_start"] = $this->formatDateLocaleVersDB($values["date_start"], 2);
        $data["date_end"] = $this->formatDateLocaleVersDB($values["date_end"], 2);
        return $this->getListeParamAsPrepared($sql, $data);
    }

    /**
     * Delete all movements attached to a container
     *
     * @param int $container_id
     * @return void
     */
    function deleteFromContainer($container_id)
    {
        $sql = "delete from movement where container_id = :container_id:";
        try {
            $this->executeSql($sql, array("container_id" => $container_id), true);
        } catch (\Exception $e) {
            $this->message->setSyslog($e->getMessage(), true);
            throw new PpciException(sprintf(_("La suppression des mouvements associés au container %s a échoué"), $container_id));
        }
    }

    /**
     * Method verifyCyclic
     * 
     * Return true if the movement is cyclic
     *
     * @param int $uid 
     *
     * @return bool
     */
    function verifyCyclic(int $uid, int $container_uid): bool
    {
        $verify = false;
        $sql = "WITH recursive containers as (
             select uid,container_uid
            from last_movement 
            where uid = :uid:
            and movement_type_id = 1
            union all
            select lm.uid, lm.container_uid
            from last_movement lm
             join containers on (containers.container_uid = lm.uid)
             )
             select uid
              from containers
              where uid <> :uid:
              ";
        $containers = $this->getListeParam($sql, ["uid" => $container_uid]);
        foreach ($containers as $container) {
            if ($container["uid"] == $uid) {
                $verify = true;
                break;
            }
        }
        return $verify;
    }
}
