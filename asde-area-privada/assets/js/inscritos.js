/**
 * Inscritos de un evento (v0.66.1): buscador y orden por las cabeceras de la tabla «Participantes».
 *
 * - Buscador: filtra las filas por nombre, sección, estado y motivo de la excepción (sin distinguir mayúsculas ni
 *   acentos; varias palabras = todas deben aparecer). Oculta con el atributo `hidden`, que grids.js ya respeta, y
 *   vuelve a la primera página.
 * - Orden: una cabecera con data-orden («texto» o «num») se pulsa para ordenar de menor a mayor, otra vez de mayor a
 *   menor. Cada celda trae su valor en data-valor. Reordena las filas de verdad (la paginación sigue ese orden).
 * Sin JavaScript se ve la tabla entera tal como llega del servidor.
 */
( function () {
	'use strict';

	function normalizar( t ) {
		var s = String( t ).toLowerCase();
		return s.normalize ? s.normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' ) : s;
	}

	function repintar( tabla ) {
		if ( tabla.asdeGrid ) {
			tabla.asdeGrid.pagina = 1;
			tabla.asdeGrid.pintar();
		} else {
			document.dispatchEvent( new window.Event( 'asde:grid' ) );
		}
	}

	function iniciar( tabla ) {
		var cuerpo = tabla.tBodies[ 0 ];
		var cabeceras = Array.prototype.slice.call( tabla.querySelectorAll( 'thead th' ) );
		var caja = tabla.parentNode;
		var campo = caja.querySelector( '[data-asde-inscritos-buscar]' );
		var cuenta = caja.querySelector( '[data-asde-inscritos-cuenta]' );

		function filas() {
			return Array.prototype.slice.call( cuerpo.rows );
		}

		function filtrar() {
			var palabras = normalizar( campo.value ).split( /\s+/ ).filter( Boolean );
			var todas = filas();
			var visibles = 0;
			todas.forEach( function ( tr ) {
				var texto = tr.getAttribute( 'data-buscar' ) || '';
				var coincide = palabras.every( function ( p ) {
					return texto.indexOf( p ) > -1;
				} );
				tr.hidden = ! coincide;
				visibles += coincide ? 1 : 0;
			} );
			if ( cuenta ) {
				cuenta.textContent = palabras.length ? visibles + ' / ' + todas.length : '';
			}
			repintar( tabla );
		}

		if ( campo ) {
			campo.addEventListener( 'input', filtrar );
			campo.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key ) {
					e.preventDefault();
				}
			} );
		}

		cabeceras.forEach( function ( th, col ) {
			var tipo = th.getAttribute( 'data-orden' );
			if ( ! tipo ) {
				return;
			}
			var boton = document.createElement( 'button' );
			boton.type = 'button';
			boton.className = 'asde-inscritos__orden';
			while ( th.firstChild ) {
				boton.appendChild( th.firstChild );
			}
			th.appendChild( boton );
			boton.addEventListener( 'click', function () {
				var asc = 'ascending' !== th.getAttribute( 'aria-sort' );
				cabeceras.forEach( function ( o ) {
					if ( o.hasAttribute( 'aria-sort' ) ) {
						o.setAttribute( 'aria-sort', 'none' );
					}
				} );
				th.setAttribute( 'aria-sort', asc ? 'ascending' : 'descending' );
				var lista = filas().map( function ( tr, i ) {
					var celda = tr.cells[ col ];
					var v = celda ? ( celda.getAttribute( 'data-valor' ) || '' ) : '';
					return { tr: tr, i: i, v: 'num' === tipo ? ( parseFloat( v ) || 0 ) : v };
				} );
				lista.sort( function ( a, b ) {
					var r = 'num' === tipo ? a.v - b.v : String( a.v ).localeCompare( String( b.v ) );
					return ( asc ? r : -r ) || a.i - b.i;
				} );
				lista.forEach( function ( x ) {
					cuerpo.appendChild( x.tr );
				} );
				repintar( tabla );
			} );
		} );
	}

	function arrancar() {
		Array.prototype.forEach.call( document.querySelectorAll( 'table[data-asde-inscritos]' ), iniciar );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', arrancar );
	} else {
		arrancar();
	}
}() );
