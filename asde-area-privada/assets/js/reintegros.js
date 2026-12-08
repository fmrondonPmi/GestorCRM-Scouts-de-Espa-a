/**
 * Reintegros (v0.47, doc 53): el campo del IBAN solo se enseña si se elige cobrar por transferencia.
 * v0.66.1: «La cuenta no es mía» también solo con transferencia, y el nombre del titular solo si está marcada.
 * Sin JavaScript se ve siempre (y el servidor solo lo exige por transferencia).
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var form = document.querySelector( '[data-asde-reintegro]' );
		if ( ! form ) {
			return;
		}
		var bloque = form.querySelector( '[data-asde-iban]' );
		var campo = form.querySelector( '[name="forma"]' );
		if ( ! bloque || ! campo ) {
			return;
		}
		var ajena = form.querySelector( '[data-asde-cuenta-ajena]' );
		var marca = form.querySelector( '[name="cuenta_ajena"]' );
		var titular = form.querySelector( '[data-asde-titular]' );
		function actualizar() {
			var transferencia = 'transferencia' === campo.value;
			bloque.hidden = ! transferencia;
			if ( ajena ) {
				ajena.hidden = ! transferencia;
			}
			if ( titular && marca ) {
				var ver = transferencia && marca.checked;
				titular.hidden = ! ver;
				titular.querySelector( 'input' ).required = ver;
			}
		}
		campo.addEventListener( 'change', actualizar );
		if ( marca ) {
			marca.addEventListener( 'change', actualizar );
		}
		actualizar();
	} );
}() );
