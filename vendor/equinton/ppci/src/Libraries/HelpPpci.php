<?php

namespace Ppci\Libraries;

/**
 * HelpPpci
 * 
 * Used to generate the help button.
 * Works with the file app/Config/help, which contains the url of help page
 * 
 */
class HelpPpci
{

    public $helps = [];

    function __construct() {
        if (file_exists(APPPATH."Config/help.php")) {
            $help = $this;
            require APPPATH."Config/help.php";
        }
    }

    function get(string $key)
    {
        if (array_key_exists($key, $this->helps)) {
            return ($this->helps[$key]);
        } else {
            return false;
        }
    }
    function set(string $key, string $address)
    {
        $this->helps[$key] = $address;
    }
}
