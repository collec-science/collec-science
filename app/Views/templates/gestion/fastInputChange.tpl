<!-- Ajout rapide d'un échantillon dans un container -->
 <script>
	var destination = "object";
 </script>
{include file="gestion/qrcode_read.tpl"}
<script>
	$(document).ready(function () {
		$(".slotFull").change(function () {
			var container_uid = $("#container_uid").val();
			var line = $("#line_number").val();
			if (!Number.isInteger(line)) {
				line = line.toUpperCase().charCodeAt(0)-64;
			}
			var column = $("#column_number").val();
			if (!Number.isInteger(column)) {
				column = column.toUpperCase().charCodeAt(0)-64;
			}
			var object_uid = $("#object_uid").val();
			if (object_uid > 0 && line > 0 && column > 0 && container_uid > 0) {
				$.getJSON(
					"containerIsSlotFull",
					{
						"container_uid": container_uid,
						"line": line,
						"column": column,
						"uid": object_uid
					},
					function (data) {
						if (data != null) {
							var res = data["isFull"];
							if (res == 1) {
								alert("{t}Cet emplacement dans le contenant est plein !{/t}");
							}
						}
					}
				);
			}
		});
		$("#arrow-container").hide();
		$("#arrow-object").hide();
		$('#start').click(function () {
			$("#arrow-container").show();
			$("#arrow-object").hide();
			$("#video-container").show();
			destination = "container";
			scanner.start().then(() => {
				updateFlashAvailability();
				searchCamera();
			});

		});
		$('#start2').click(function () {
			destination = "object";
			$("#video-container").show();
			$("#arrow-object").show();
			$("#arrow-container").hide();
			scanner.start().then(() => {
				updateFlashAvailability();
				searchCamera();
			});
		});
		$('#stop').click(function () {
			$("#video-container").hide();
			$("#arrow-container").hide();
			$("#arrow-object").hide();
			scanner.stop();
		});
		var cuid = $("#container_uid").val();
		if (cuid.length > 0) {
			getDetail(cuid, "container");
		}
		function getDetail(uid, champ) {
			/*
			 * Retourne le detail d'un objet, par interrogation ajax
			 */
			if (uid.length > 0) {
				var url = "objectGetDetail";
				var chaine;
				var is_container = 0;
				if (champ == "container") {
					is_container = 1;
				}

				$.ajax({
					url: url, method: "GET", data: { uid: uid, is_container: is_container }, success: function (djs) {
						var data = JSON.parse(djs);
						if (data.length > 0) {
							if (!isNaN(data[0].uid)) {
								var id = "", type = "";
								if (data[0].identifier) {
									id = data[0].identifier;
								}
								if (data[0].type_name) {
									type = " (" + data[0].type_name + ")";
								}
								chaine = id + type;
								$("#" + champ + "_uid").val(data[0].uid);
								$("#" + champ + "_detail").val(chaine);
							} else {
								$("#" + champ + "_uid").val("");
								$("#" + champ + "_detail").val("");
							}
						} else {
							/*
							 * vidage des champs
							 */
							$("#" + champ + "_uid").val("");
							$("#" + champ + "_detail").val("");
						}
						/*
						 * Reinitialisation de la zone de lecture
						 */
						$("#valeur-scan").val("");
					}
				});
			}
		}
	});
</script>

<div class="container">
	<h2>{t}Entrer ou déplacer dans un contenant{/t}</h2>
	<div class="row">
		<form class="form-horizontal  fastform" id="fastInputForm" method="post" action="fastInputWrite">
			<input type="hidden" name="moduleBase" value="fastInput">
			<input type="hidden" name="movement_id" value="0">
			<input type="hidden" id="read_optical" name="read_optical" value="{$read_optical}">
			<div class="row">
				<label for="container_uid" class="form-label col-4">
					<img id="arrow-container" src="display/images/right-arrow.png" height="25">
					<span class="red">*</span> {t}UID du contenant :{/t}
				</label>
				<div class="col-md-3">
					<input id="container_uid" type="text" name="container_uid" required value="{$container_uid}" class="form-control slotFull" autocomplete="off">
				</div>
				<div class="col-md-3 offset-md-1">
					<button type="button" id="container_search" class="btn btn-primary">{t}Chercher...{/t}</button>
				</div>
			</div>
			<div class="row">
				<div class="col-md-8 offset-md-4 ">
					<input id="container_detail" type="text" class="form-control" disabled>
				</div>
			</div>

			<div class="row">
				<label for="object_uid" class="form-label col-4">
					<img id="arrow-object" src="display/images/right-arrow.png" height="25">
					<span class="red">*</span> {t}UID de l'objet :{/t}
				</label>
				<div class="col-3">
					<input id="object_uid" type="text" name="object_uid" required value="" class="form-control" autofocus autocomplete="off">
				</div>
				<div class="col-3 offset-md-1">
					<button type="button" id="object_search" class="btn btn-primary">{t}Chercher...{/t}</button>
				</div>
			</div>
			<div class="row">
				<div class="col-8 offset-md-4 ">
					<input id="object_detail" type="text" class="form-control" disabled>
				</div>
			</div>
			<div class="row">
				<label for="storage_location" class="form-label col-4">
					{t}Emplacement dans le contenant (format libre) :{/t}</label>
				<div class="col-8">
					<input id="storage_location" name="storage_location" value="{$data.storage_location}" class="form-control">
				</div>
			</div>
			<div class="row">
				<label for="line_number" class="form-label col-4">{t}N° de ligne :{/t}</label>
				<div class="col-8">
					<input id="line_number" name="line_number" value="{$data.line_number}" class="form-control slotFull" title="{t}N° de la ligne de rangement dans le container{/t}">
				</div>
			</div>
			<div class="row">
				<label for="column_number" class="form-label col-4">{t}N° de colonne :{/t}</label>
				<div class="col-8">
					<input id="column_number" name="column_number" value="{$data.column_number}" class="form-control slotFull" title="{t}N° de la colonne de rangement dans le container{/t}">
				</div>
			</div>



			<div class="row">
				<label for="movement_date" class="form-label col-4"><span class="red">*</span>
					{t}Date/heure :{/t}</label>
				<div class="col-8">
					<input id="movement_date" name="movement_date" required value="{$data.movement_date}" class="form-control datetimepicker">
				</div>
			</div>

			<div class="row">
				<label for="movement_comment" class="form-label col-4">{t}Commentaire :{/t}</label>
				<div class="col-8">
					<textarea class="form-control" id="movement_comment" name="movement_comment" rows="3"></textarea>
				</div>
			</div>
			<div class="row d-inline">
				<span class="messagebas"><span class="red">*</span>&nbsp;{t}Donnée obligatoire{/t}</span>
			</div>
			<div class="row d-flex justify-content-center">
				<div class="col-auto">
					<button type="submit" class="btn btn-primary button-valid">
						{t}Entrer ou déplacer dans le contenant{/t}
					</button>
				</div>

			</div>

			{$csrf}
		</form>
	</div>
</div>
<!-- Lecture par douchette -->
<div class="container">
	<fieldset>
		<legend>{t}Lecture optique par douchette{/t}</legend>
		<div class="form-horizontal ">
			<div class="row d-flex justify-content-center">
				<div class="col-auto">
					<button id="destObject" class="btn btn-success">
						{t}Lecture de l'objet à entrer ou déplacer{/t}
					</button>
				</div>
				<div class="col-auto">
					<button id="destContainer" class="btn btn-success">
						{t}Lecture du contenant{/t}
					</button>
				</div>
			</div>
			<div class="row">
				<label for="valeur-scan" class="form-label col-4">{t}Valeur lue :{/t}</label>
				<div class="col-8">
					<input id="valeur-scan" type="text" class="form-control" placeholder="{t}Placez le curseur dans cette zone et scannez l'étiquette{/t}">
				</div>
			</div>
		</div>
	</fieldset>
</div>

<!-- Rajout pour la lecture optique -->
<div class="container" id="optical">
	<fieldset>
		<legend>{t}Lecture par la caméra{/t}</legend>
		<div class="form-horizontal ">
			<div class="row d-flex justify-content-center">
				<div class="col-auto">
					<button id="start" class="btn btn-success">{t}Lecture du contenant{/t}</button>
				</div>
				<div class="col-auto">
					<button id="start2" class="btn btn-success">{t}Lecture de l'objet à entrer ou déplacer{/t}</button>
				</div>
				<div class="col-auto">
					<button id="stop" class="btn btn-danger">{t}Arrêter la lecture{/t}</button>
				</div>
			</div>
		</div>
		{include file="gestion/scanner.tpl"}
	</fieldset>
</div>