<script>
	$(document).ready(function () {
		$("#copyMails").click(function () {
			var temp = $("<input>");
			$("body").append(temp);
			temp.val($("#mails").val()).select();
			document.execCommand("copy");
			temp.remove();
			$("#message").text("{t}Adresses enregistrées dans le presse-papiers{/t}");
			$("#messageDiv").show();
		});
	});
</script>
<div class="container">
	<div class="row align-items-center">
		<div class="col-auto">
			<h2>{t}Liste des logins déclarés dans le module de gestion des droits{/t}</h2>
		</div>
		<div class="col-auto">
			{$help}
		</div>
	</div>
	<div class="row">
		<a href="aclloginChange?acllogin_id=0">
			{t}Nouveau login...{/t}
		</a>
		<table id="loginListe" class="table table-bordered table-hover datatable-searching display" id="table_id" data-order='[[ 0, "asc" ]]' data-page-length='25'>
			<thead>
				<tr>
					<th>{t}Utilisateur{/t}</th>
					<th>{t}Login employé{/t}</th>
					<th>{t}Email{/t}</th>
					<th>{t}Double identification activée ?{/t}</th>
				</tr>
			</thead>
			<tbody>
				{section name=lst loop=$data}
				<tr>
					<td>
						<a href="aclloginChange?acllogin_id={$data[lst].acllogin_id}">
							{$data[lst].logindetail}
						</a>
					</td>
					<td>{$data[lst].login}</td>
					<td class="nowrap">
						<div class="mail">{$data[lst].email}</div>
					</td>
					<td class="center">{if $data[lst].totp_key == 1}{t}oui{/t}{/if}</td>
				</tr>
				{/section}
			</tbody>
		</table>
	</div>

	<div class="row">
		<div class="col-12">
			<form class="form-horizontal">
				<div class="row">
					<label for="mails" class="form-label col-2">
						{t}Adresses mails :{/t}
					</label>
					<div class="col-9">
						<input class="form-control" id="mails" value="{$emails}" readonly>
					</div>
					<div class="col-1">
						<img src="display/images/copy.png" height="24" id="copyMails">
					</div>
				</div>
			</form>
		</div>
	</div>
</div>