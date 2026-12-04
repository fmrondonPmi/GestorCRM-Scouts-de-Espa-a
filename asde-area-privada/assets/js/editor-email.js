/**
 * Personalización de emails (Datos del grupo → «Personalización de emails»).
 *
 * - Abre la ventana con el mensaje elegido: dónde se envía, el asunto y el texto.
 * - El texto se escribe en un editor visual sencillo (negrita, cursiva, subrayado, listas, enlaces y datos
 *   automáticos como {grupo}). No enseña nunca el código HTML: al enviar, el contenido va a un campo oculto.
 * - Sin JavaScript no hay ventana: la pestaña solo enseña la lista.
 */
( function () {
	'use strict';

	var DATOS = 'data-asde-email-abrir';

	function ready( fn ) {
		if ( 'loading' === document.readyState ) {
			document.addEventListener( 'DOMContentLoaded', fn );
		} else {
			fn();
		}
	}

	ready( function () {
		// Visualizar: el email tal como saldría, con datos de ejemplo, en una ventana (marco aislado, sin scripts).
		var vista = document.querySelector( '[data-asde-email-vista]' );
		if ( vista && 'function' === typeof vista.showModal ) {
			var hueco = vista.querySelector( '[data-asde-email-vista-marco]' );
			Array.prototype.forEach.call( document.querySelectorAll( '[data-asde-email-ver]' ), function ( b ) {
				b.addEventListener( 'click', function () {
					var d = null;
					try {
						d = JSON.parse( b.getAttribute( 'data-asde-email-ver' ) );
					} catch ( e ) {
						return;
					}
					vista.querySelector( '[data-asde-email-vista-titulo]' ).textContent = d.etiqueta;
					vista.querySelector( '[data-asde-email-vista-asunto]' ).textContent = d.asunto;
					// El marco se crea aquí (el servidor no deja <iframe> en las plantillas): aislado, sin scripts.
					var marco = document.createElement( 'iframe' );
					marco.className = 'asde-email-vista__marco';
					marco.setAttribute( 'sandbox', '' );
					marco.setAttribute( 'title', hueco.getAttribute( 'data-titulo' ) || '' );
					marco.srcdoc = d.html;
					hueco.textContent = '';
					hueco.appendChild( marco );
					vista.showModal();
				} );
			} );
			Array.prototype.forEach.call( vista.querySelectorAll( '[data-asde-cerrar]' ), function ( b ) {
				b.addEventListener( 'click', function () {
					vista.close();
				} );
			} );
		}

		var dialogo = document.querySelector( '[data-asde-email-modal]' );
		if ( ! dialogo || 'function' !== typeof dialogo.showModal ) {
			return;
		}
		var form = dialogo.querySelector( '[data-asde-email-form]' );
		var area = dialogo.querySelector( '[data-asde-ed-area]' );
		var valor = dialogo.querySelector( '[data-asde-ed-valor]' );
		var variables = dialogo.querySelector( '[data-asde-ed-variable]' );
		var restaurar = dialogo.querySelector( '[data-asde-email-restaurar]' );
		var rango = null;

		// El servidor (wp_kses) quita estos atributos del HTML: se ponen aquí. Sin JavaScript no hay editor.
		area.setAttribute( 'contenteditable', 'true' );
		area.setAttribute( 'aria-multiline', 'true' );
		area.setAttribute( 'aria-labelledby', 'asde-email-texto-etiqueta' );

		try {
			document.execCommand( 'defaultParagraphSeparator', false, 'p' );
		} catch ( e ) {
			// Sin esa orden el navegador usa <div>; el servidor los convierte a párrafos al limpiar el texto.
		}

		function guardarSeleccion() {
			var sel = window.getSelection();
			if ( sel && sel.rangeCount && area.contains( sel.anchorNode ) ) {
				rango = sel.getRangeAt( 0 ).cloneRange();
			}
		}
		function restaurarSeleccion() {
			area.focus();
			if ( rango ) {
				var sel = window.getSelection();
				sel.removeAllRanges();
				sel.addRange( rango );
			}
		}
		[ 'keyup', 'mouseup', 'blur', 'input' ].forEach( function ( ev ) {
			area.addEventListener( ev, guardarSeleccion );
		} );

		function orden( cmd ) {
			restaurarSeleccion();
			if ( 'link' === cmd ) {
				var barra = dialogo.querySelector( '[data-asde-ed="link"]' );
				var url = window.prompt( barra.getAttribute( 'data-asde-pregunta' ) || 'https://', 'https://' );
				if ( url && /^(https?:\/\/|mailto:|\{url\}|\{enlace\})/i.test( url.trim() ) ) {
					document.execCommand( 'createLink', false, url.trim() );
				}
			} else {
				document.execCommand( cmd, false, null );
			}
			guardarSeleccion();
		}
		Array.prototype.forEach.call( dialogo.querySelectorAll( '[data-asde-ed]' ), function ( b ) {
			// mousedown + preventDefault: el botón no quita la selección del texto.
			b.addEventListener( 'mousedown', function ( e ) {
				e.preventDefault();
			} );
			b.addEventListener( 'click', function () {
				orden( b.getAttribute( 'data-asde-ed' ) );
			} );
		} );

		variables.addEventListener( 'change', function () {
			var v = variables.value;
			variables.value = '';
			if ( v ) {
				restaurarSeleccion();
				document.execCommand( 'insertText', false, '{' + v + '}' );
				guardarSeleccion();
			}
		} );

		// Se pega siempre como texto: sin colores ni tipos de letra de otros programas.
		area.addEventListener( 'paste', function ( e ) {
			var t = e.clipboardData && e.clipboardData.getData( 'text/plain' );
			if ( 'string' === typeof t ) {
				e.preventDefault();
				document.execCommand( 'insertText', false, t );
			}
		} );

		function abrir( d ) {
			dialogo.querySelector( '[data-asde-email-titulo]' ).textContent = d.etiqueta;
			dialogo.querySelector( '[data-asde-email-donde]' ).textContent = d.donde;
			dialogo.querySelector( '[data-asde-email-clave]' ).value = d.clave;
			dialogo.querySelector( '[data-asde-email-asunto]' ).value = d.asunto;
			area.innerHTML = d.cuerpo;
			restaurar.hidden = ! d.personalizado;
			while ( variables.options.length > 1 ) {
				variables.remove( 1 );
			}
			Object.keys( d.variables || {} ).forEach( function ( k ) {
				var o = document.createElement( 'option' );
				o.value = k;
				o.textContent = d.variables[ k ] + ' — {' + k + '}';
				variables.appendChild( o );
			} );
			rango = null;
			dialogo.showModal();
		}

		Array.prototype.forEach.call( document.querySelectorAll( '[' + DATOS + ']' ), function ( b ) {
			b.addEventListener( 'click', function () {
				var d = null;
				try {
					d = JSON.parse( b.getAttribute( DATOS ) );
				} catch ( e ) {
					return;
				}
				abrir( d );
			} );
		} );

		Array.prototype.forEach.call( dialogo.querySelectorAll( '[data-asde-cerrar]' ), function ( b ) {
			b.addEventListener( 'click', function () {
				dialogo.close();
			} );
		} );

		form.addEventListener( 'submit', function () {
			valor.value = area.innerHTML;
		} );
	} );
}() );
