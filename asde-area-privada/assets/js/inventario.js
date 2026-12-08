/**
 * Inventario de material (v0.19, doc 32). Mejora progresiva: sin JavaScript todo
 * funciona con recargas.
 *
 * 1. Filtros de la lista (tipo y texto) en el navegador, sin recargar.
 * 2. Al marcar para la lista de compra un material del que ya hay bastantes
 *    unidades (v0.30, P-62: antes era al revés), se pregunta «¿seguro que hace falta
 *    comprar más?» (no bloquea: si se acepta, queda marcado).
 * 3. «Nueva lista de compra»: importes y total en vivo y, v0.30 (P-63), «Añadir
 *    otra línea» de material nuevo sin recargar.
 * 4. El «+» del tipo abre los tipos en la ventana emergente; al cerrarla, el
 *    desplegable se actualiza sin recargar (no se pierde lo escrito) y queda
 *    elegido el tipo recién creado.
 */
( function () {
	'use strict';

	function normal( t ) {
		return ( t || '' ).toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' ).trim();
	}

	function euros( v ) {
		return v.toLocaleString( 'es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 } ) + ' €';
	}

	/** «12,50», «12.5», «1.234,50» → 12.5; vacío o no válido → null. */
	function importe( texto ) {
		var v = ( texto || '' ).replace( /[\s€]/g, '' );
		if ( '' === v ) {
			return null;
		}
		if ( -1 !== v.indexOf( ',' ) ) {
			v = v.replace( /\./g, '' ).replace( ',', '.' );
		}
		return /^\d+(\.\d{1,2})?$/.test( v ) ? parseFloat( v ) : null;
	}

	// ---------------------------------------------------------------------
	// 1. Filtros
	// ---------------------------------------------------------------------
	var filtro = document.querySelector( '[data-asde-inv-filtro]' );
	var compra = document.querySelector( '[data-asde-inv-compra]' );
	if ( filtro && compra ) {
		var q = filtro.querySelector( '[name="q"]' );
		var tipo = filtro.querySelector( '[name="tipo"]' );
		var vacio = compra.querySelector( '.asde-inv-vacio' );
		var filas = compra.querySelectorAll( 'tbody tr' );
		var aplicar = function () {
			var texto = normal( q.value );
			var t = tipo.value;
			var vistas = 0;
			Array.prototype.forEach.call( filas, function ( tr ) {
				var ok = ( '0' === t || tr.getAttribute( 'data-tipo' ) === t ) && ( '' === texto || -1 !== ( tr.getAttribute( 'data-texto' ) || '' ).indexOf( texto ) );
				tr.hidden = ! ok;
				vistas += ok ? 1 : 0;
			} );
			if ( vacio ) {
				vacio.hidden = vistas > 0;
			}
		};
		q.addEventListener( 'input', aplicar );
		tipo.addEventListener( 'change', aplicar );
		// «Ver también los dados de baja» sí necesita al servidor.
		var bajas = filtro.querySelector( '[name="bajas"]' );
		if ( bajas ) {
			bajas.addEventListener( 'change', function () {
				filtro.submit();
			} );
		}
	}

	// ---------------------------------------------------------------------
	// 2. Marcar para la lista de compra
	// ---------------------------------------------------------------------
	if ( compra ) {
		var umbral = parseInt( compra.getAttribute( 'data-umbral' ) || '5', 10 );
		var contador = compra.querySelector( '[data-asde-inv-marcados]' );
		var contar = function () {
			var n = compra.querySelectorAll( 'input[name="m[]"]:checked' ).length;
			if ( contador ) {
				contador.textContent = 0 === n ? '' : ( 1 === n ? asdeT( '1 item of equipment ticked' ) : asdeT( '%s items of equipment ticked', String( n ) ) );
			}
			return n;
		};
		compra.addEventListener( 'change', function ( e ) {
			var c = e.target;
			if ( ! c.matches || ! c.matches( 'input[name="m[]"]' ) ) {
				return;
			}
			var cantidad = parseInt( c.getAttribute( 'data-cantidad' ) || '0', 10 );
			// P-62 (v0.30): se pregunta cuando ya hay bastantes (con el umbral a 0, nunca).
			if ( c.checked && umbral > 0 && cantidad >= umbral ) {
				var nombre = c.getAttribute( 'data-nombre' ) || '';
				var pregunta = 1 === cantidad
					? asdeT( 'There is already 1 unit of "%s" in the inventory. Do more really need to be bought?', nombre )
					: asdeT( 'There are already %1$s units of "%2$s" in the inventory. Do more really need to be bought?', String( cantidad ), nombre );
				if ( ! window.confirm( pregunta ) ) {
					c.checked = false;
				}
			}
			contar();
		} );
		// v0.64.23: «marcar todos» en la cabecera (los que no esconde el filtro, de todas las páginas; sin preguntar
		// por las unidades de cada uno, que solo importa al hacer la lista de compra marcando de uno en uno).
		var todos = compra.querySelector( '[data-asde-inv-todos]' );
		var visibles = function () {
			return Array.prototype.filter.call( compra.querySelectorAll( 'tbody tr:not([hidden]):not(.asde-grid-filtrada) input[name="m[]"]' ), function ( c ) {
				return ! c.disabled;
			} );
		};
		var sincronizarTodos = function () {
			if ( ! todos ) {
				return;
			}
			var v = visibles();
			var marcados = v.filter( function ( c ) {
				return c.checked;
			} ).length;
			todos.checked = v.length > 0 && marcados === v.length;
			todos.indeterminate = marcados > 0 && marcados < v.length;
		};
		if ( todos ) {
			todos.hidden = false;
			todos.addEventListener( 'change', function () {
				visibles().forEach( function ( c ) {
					c.checked = todos.checked;
				} );
				contar();
				sincronizarTodos();
			} );
			compra.addEventListener( 'change', sincronizarTodos );
			if ( filtro ) {
				filtro.addEventListener( 'input', sincronizarTodos );
				filtro.addEventListener( 'change', sincronizarTodos );
			}
		}
		compra.addEventListener( 'submit', function ( e ) {
			var boton = e.submitter && e.submitter.hasAttribute && e.submitter.hasAttribute( 'data-asde-inv-masiva' ) ? e.submitter : null;
			if ( boton ) {
				// Acciones sobre lo marcado: hace falta algo marcado y, para dar de baja, confirmar.
				var n = contar();
				if ( 0 === n ) {
					window.alert( asdeT( 'Tick at least one item of equipment first.' ) );
					e.preventDefault();
				} else if ( boton.hasAttribute( 'data-asde-inv-baja' ) && ! window.confirm( 1 === n ? asdeT( 'Write off the 1 ticked item of equipment?' ) : asdeT( 'Write off the %s ticked items of equipment?', String( n ) ) ) ) {
					e.preventDefault();
				}
				return;
			}
			// v0.30: sin nada marcado también se puede seguir, para una lista solo de material nuevo.
			if ( 0 === contar() && ! window.confirm( asdeT( 'You have not ticked any equipment from the inventory. Prepare a list with new equipment only?' ) ) ) {
				e.preventDefault();
			}
		} );
		contar();
	}

	// ---------------------------------------------------------------------
	// 3. Nueva lista: importes y total
	// ---------------------------------------------------------------------
	var nueva = document.querySelector( '[data-asde-inv-nueva]' );
	if ( nueva ) {
		var total = nueva.querySelector( '[data-asde-inv-total]' );
		var recalcular = function () {
			var suma = 0;
			var sinPrecio = false;
			Array.prototype.forEach.call( nueva.querySelectorAll( '[data-asde-inv-linea]' ), function ( tr ) {
				var c = parseInt( tr.querySelector( '[data-asde-inv-cantidad]' ).value || '0', 10 ) || 0;
				var p = importe( tr.querySelector( '[data-asde-inv-precio]' ).value );
				var celda = tr.querySelector( '[data-asde-inv-importe]' );
				var desc = tr.querySelector( '[data-asde-inv-desc]' );
				if ( desc && '' === desc.value.trim() ) {
					// Fila de material nuevo en blanco: no cuenta.
					celda.textContent = '—';
					tr.classList.remove( 'asde-fila--cancelada' );
					return;
				}
				tr.classList.toggle( 'asde-fila--cancelada', 0 === c );
				if ( null === p ) {
					celda.textContent = '—';
					sinPrecio = sinPrecio || c > 0;
					return;
				}
				celda.textContent = euros( p * c );
				suma += p * c;
			} );
			total.textContent = euros( suma ) + ( sinPrecio ? ' ' + asdeT( '+ no price' ) : '' );
		};
		nueva.addEventListener( 'input', recalcular );
		recalcular();

		// v0.30 (P-63): «Añadir otra línea» de material nuevo sin recargar (sin JavaScript, el
		// botón envía el formulario y vuelve con una fila más).
		var nuevos = nueva.querySelector( '[data-asde-inv-nuevos]' );
		var otra = nueva.querySelector( '[data-asde-inv-otra]' );
		if ( nuevos && otra ) {
			otra.addEventListener( 'click', function ( e ) {
				var filas = nuevos.querySelectorAll( '[data-asde-inv-nuevo]' );
				var modelo = filas[ filas.length - 1 ];
				if ( ! modelo ) {
					return; // Sin fila de modelo: que lo haga el servidor.
				}
				e.preventDefault();
				var i = filas.length;
				var fila = modelo.cloneNode( true );
				Array.prototype.forEach.call( fila.querySelectorAll( 'input' ), function ( campo ) {
					campo.name = campo.name.replace( /\[\d+\]$/, '[' + i + ']' );
					campo.id = campo.id.replace( /-\d+$/, '-' + i );
					campo.value = campo.hasAttribute( 'data-asde-inv-cantidad' ) ? '1' : '';
				} );
				Array.prototype.forEach.call( fila.querySelectorAll( 'label' ), function ( label ) {
					label.htmlFor = label.htmlFor.replace( /-\d+$/, '-' + i );
					label.textContent = label.textContent.replace( /\d+/, String( i + 1 ) );
				} );
				nuevos.appendChild( fila );
				recalcular();
				fila.querySelector( '[data-asde-inv-desc]' ).focus();
			} );
		}
	}

	// ---------------------------------------------------------------------
	// 4. Tipos: refrescar el desplegable al cerrar la ventana emergente
	// ---------------------------------------------------------------------
	var select = document.querySelector( '[data-asde-inv-tipos]' );
	var mas = document.querySelector( '[data-asde-inv-mas]' );
	if ( select && mas && window.fetch ) {
		document.addEventListener( 'asde:modal-cerrado', function ( e ) {
			e.preventDefault(); // Sin recargar: se perdería lo escrito en el formulario.
			var antes = {};
			Array.prototype.forEach.call( select.options, function ( o ) {
				antes[ o.value ] = true;
			} );
			window.fetch( mas.href, { credentials: 'same-origin', headers: { 'X-Asde-Json': '1' } } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( r ) {
					if ( ! r || ! r.success ) {
						return;
					}
					var elegido = select.value;
					var nuevo = 0;
					while ( select.options.length > 1 ) {
						select.remove( 1 ); // La primera es «Sin tipo».
					}
					r.data.tipos.forEach( function ( t ) {
						select.add( new window.Option( t.nombre, String( t.id ) ) );
						if ( ! antes[ String( t.id ) ] && t.id > nuevo ) {
							nuevo = t.id;
						}
					} );
					select.value = nuevo ? String( nuevo ) : elegido;
					if ( select.value !== ( nuevo ? String( nuevo ) : elegido ) ) {
						select.value = '0'; // El que estaba elegido se ha borrado.
					}
				} )
				.catch( function () {
					window.location.reload();
				} );
		} );
	}

	// ---------------------------------------------------------------------
	// 5. Camisas del uniforme (v0.29): modelo y talla solo con el tipo «Camisa
	// uniforme»; la descripción deja de ser obligatoria (se pone sola) y la talla
	// enseña solo las del modelo elegido.
	// ---------------------------------------------------------------------
	var camisa = document.querySelector( '[data-asde-inv-camisa]' );
	if ( select && camisa ) {
		var modelo = camisa.querySelector( 'select[name="modelo"]' );
		var tallas_radio = camisa.querySelectorAll( 'input[name="talla"]' );
		var desc = document.getElementById( 'asde-inv-desc' );
		var asterisco = document.querySelector( '[data-asde-inv-no-camisa]' );
		var mostrar = function () {
			var es = '0' !== camisa.getAttribute( 'data-asde-inv-camisa' ) && select.value === camisa.getAttribute( 'data-asde-inv-camisa' );
			camisa.hidden = ! es;
			modelo.required = es;
			// Un grupo de radios: basta marcar «required» en uno para que se exija elegir una talla.
			Array.prototype.forEach.call( tallas_radio, function ( r ) {
				r.required = es;
			} );
			if ( desc ) {
				desc.required = ! es;
			}
			if ( asterisco ) {
				asterisco.hidden = es;
			}
		};
		// La lista de tallas enseña solo las del modelo elegido; las de otro modelo se desmarcan y se desactivan
		// (así no se envían ni estorban al comprobar el formulario).
		var tallas = function () {
			Array.prototype.forEach.call( camisa.querySelectorAll( '.asde-inv-tallas__lista' ), function ( ul ) {
				var suyo = ul.getAttribute( 'data-modelo' ) === modelo.value;
				ul.hidden = ! suyo;
				Array.prototype.forEach.call( ul.querySelectorAll( 'input[name="talla"]' ), function ( r ) {
					r.disabled = ! suyo;
					if ( ! suyo ) {
						r.checked = false;
					}
				} );
			} );
		};
		select.addEventListener( 'change', mostrar );
		modelo.addEventListener( 'change', tallas );
		mostrar();
		tallas();
	}
} )();
