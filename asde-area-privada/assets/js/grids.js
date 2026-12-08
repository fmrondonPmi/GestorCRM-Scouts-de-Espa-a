/**
 * Paginación de los grids (v0.61, doc 64, skill «grids-area-privada»).
 *
 * Toda tabla de datos del área privada va paginada. Las que se paginan en el servidor (clase Tabla: orden, filtros,
 * muchas filas) ya traen su barra; el resto lleva `data-asde-paginar` y esta rutina las pagina en el navegador con el
 * MISMO aspecto y los mismos textos que la barra del servidor (nav.asde-paginacion):
 *  - 10 filas por página por defecto; 5 en pantallas estrechas (≤ 600 px) si la persona no ha elegido otro tamaño;
 *  - el tamaño que elige la persona se recuerda en su perfil (el mismo aviso AJAX que usa el listado de Usuarios);
 *  - una fila con una sola celda que ocupa todo el ancho (colspan) es el detalle de la anterior y viaja con ella;
 *  - una fila con el atributo `hidden` (otro script la ha filtrado) no cuenta;
 *  - las tablas que cambian de filas (lista cargada por AJAX o fila añadida) se vuelven a paginar solas.
 * Sin JavaScript se ven todas las filas (mejora progresiva).
 *
 * v0.66.1 · ORDEN Y FILTRO EN TODOS LOS GRIDS (skill «orden-filtro-grids-area-privada»):
 *  - cada cabecera con texto se convierte en un botón que ordena (1.º clic ascendente, 2.º descendente, 3.º vuelve al
 *    orden original); detecta números («1.234,50 €»), fechas (dd/mm/aaaa) y texto (sin distinguir acentos ni mayúsculas);
 *    el valor de una celda es su atributo data-valor o, si no lo tiene, su texto (sin formularios ni «details»);
 *  - encima de la tabla, un cuadro plegable «Filtrar…» con un buscador general y un campo por columna (desplegable si
 *    la columna tiene pocos valores distintos, texto si no);
 *  - se excluye una columna con data-sin-orden / data-sin-filtro en su <th> (las de acciones se excluyen solas: su
 *    cabecera no tiene texto visible) y una tabla entera con data-asde-sin-orden / data-asde-sin-filtro="motivo";
 *  - th data-filtro="lista" o "texto" fuerza el tipo de campo del filtro.
 */
( function () {
	'use strict';

	var OPCIONES = [ 5, 10, 15, 20, 25, 30, 35, 40, 45, 50 ];
	var config = window.asdeGrids || {};
	var contador = 0;

	function porPaginaInicial() {
		var elegido = parseInt( config.elegido, 10 ) || 0;
		if ( OPCIONES.indexOf( elegido ) > -1 ) {
			return elegido;
		}
		return window.matchMedia && window.matchMedia( '(max-width: 600px)' ).matches ? 5 : 10;
	}

	var porPagina = porPaginaInicial();
	var grids = [];

	function esDetalle( tr ) {
		return 1 === tr.cells.length && tr.cells[ 0 ].colSpan > 1;
	}

	function Grid( tabla ) {
		this.tabla = tabla;
		this.pagina = 1;
		this.id = 'asde-grid-' + ( ++contador );
		this.caja = document.createElement( 'div' );
		this.caja.className = 'asde-grid-paginas';
		tabla.parentNode.insertBefore( this.caja, tabla.nextSibling );
		var self = this;
		this.caja.addEventListener( 'click', function ( e ) {
			var a = e.target.closest ? e.target.closest( 'a[data-pag]' ) : null;
			if ( a ) {
				e.preventDefault();
				self.pagina = parseInt( a.getAttribute( 'data-pag' ), 10 ) || 1;
				self.pintar();
			}
		} );
		this.caja.addEventListener( 'change', function ( e ) {
			if ( e.target.matches && e.target.matches( '[data-tamano]' ) ) {
				cambiarTamano( parseInt( e.target.value, 10 ) );
			}
		} );
		this.firma = '';
	}

	// Grupos de filas: cada fila de datos con sus filas de detalle.
	Grid.prototype.grupos = function ( todas ) {
		var grupos = [];
		var filas = this.tabla.querySelectorAll( ':scope > tbody > tr' );
		Array.prototype.forEach.call( filas, function ( tr ) {
			if ( ! todas && ( tr.hasAttribute( 'hidden' ) || tr.classList.contains( 'asde-grid-filtrada' ) ) ) {
				return;
			}
			if ( esDetalle( tr ) && grupos.length ) {
				grupos[ grupos.length - 1 ].push( tr );
			} else {
				grupos.push( [ tr ] );
			}
		} );
		return grupos;
	};

	Grid.prototype.pintar = function () {
		var grupos = this.grupos();
		var n = grupos.length;
		var paginas = Math.max( 1, Math.ceil( n / porPagina ) );
		this.pagina = Math.min( Math.max( 1, this.pagina ), paginas );
		var desde = ( this.pagina - 1 ) * porPagina;
		var hasta = Math.min( n, desde + porPagina );
		Array.prototype.forEach.call( this.tabla.querySelectorAll( ':scope > tbody > tr' ), function ( tr ) {
			tr.classList.remove( 'asde-grid-oculta' );
		} );
		grupos.forEach( function ( g, i ) {
			if ( i < desde || i >= hasta ) {
				g.forEach( function ( tr ) {
					tr.classList.add( 'asde-grid-oculta' );
				} );
			}
		} );
		this.caja.innerHTML = this.barra( n, paginas, desde, hasta );
		this.firma = this.tabla.tBodies.length + ':' + this.tabla.querySelectorAll( ':scope > tbody > tr' ).length;
	};

	Grid.prototype.barra = function ( n, paginas, desde, hasta ) {
		var actual = this.pagina;
		var lista = [];
		var p;
		for ( p = 1; p <= paginas; p++ ) {
			if ( 1 === p || p === paginas || Math.abs( p - actual ) <= 2 ) {
				lista.push( p );
			} else if ( '…' !== lista[ lista.length - 1 ] ) {
				lista.push( '…' );
			}
		}
		var boton = function ( activo, destino, texto, etiqueta ) {
			return activo
				? '<li><a href="#" data-pag="' + destino + '" aria-label="' + asdeEsc( etiqueta ) + '">' + texto + '</a></li>'
				: '<li><span class="is-disabled" aria-hidden="true">' + texto + '</span></li>';
		};
		var html = '<nav class="asde-paginacion" aria-label="' + asdeEsc( asdeT( 'Pagination' ) ) + '"><p class="asde-paginacion__info">'
			+ ( n ? asdeT( 'Showing %1$s–%2$s of %3$s', desde + 1, hasta, n ) : asdeT( 'Showing %1$s–%2$s of %3$s', 0, 0, 0 ) ) + '</p>';
		if ( paginas > 1 ) {
			html += '<ul class="asde-paginacion__botones">'
				+ boton( actual > 1, 1, '«', asdeT( 'First page' ) )
				+ boton( actual > 1, actual - 1, '‹', asdeT( 'Previous page' ) );
			lista.forEach( function ( q ) {
				if ( '…' === q ) {
					html += '<li><span class="asde-paginacion__hueco" aria-hidden="true">…</span></li>';
				} else if ( q === actual ) {
					html += '<li><span class="is-current" aria-current="page">' + q + '</span></li>';
				} else {
					html += '<li><a href="#" data-pag="' + q + '" aria-label="' + asdeEsc( asdeT( 'Page %s', q ) ) + '">' + q + '</a></li>';
				}
			} );
			html += boton( actual < paginas, actual + 1, '›', asdeT( 'Next page' ) )
				+ boton( actual < paginas, paginas, '»', asdeT( 'Last page' ) )
				+ '</ul>';
		}
		html += '<div class="asde-paginacion__tamano"><label for="' + this.id + '-tam">' + asdeT( 'Show' ) + '</label>'
			+ '<select id="' + this.id + '-tam" data-tamano>'
			+ OPCIONES.map( function ( o ) {
				return '<option value="' + o + '"' + ( o === porPagina ? ' selected' : '' ) + '>' + o + '</option>';
			} ).join( '' )
			+ '</select><span>' + asdeT( 'per page' ) + '</span></div></nav>';
		return html;
	};

	// ------------------------------------------------------------------
	// Orden por cabeceras y cuadro «Filtrar…» (v0.66.1)
	// ------------------------------------------------------------------

	function normalizar( t ) {
		var x = String( t ).toLowerCase();
		return x.normalize ? x.normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' ) : x;
	}

	function textoCelda( td ) {
		if ( ! td ) {
			return '';
		}
		if ( td.hasAttribute( 'data-valor' ) ) {
			return td.getAttribute( 'data-valor' );
		}
		var c = td.cloneNode( true );
		Array.prototype.forEach.call( c.querySelectorAll( 'form, details, script, style, select, textarea, .screen-reader-text' ), function ( n ) {
			n.parentNode.removeChild( n );
		} );
		var t = ( c.textContent || '' ).replace( /\s+/g, ' ' ).trim();
		if ( '' === t ) {
			// Una celda que solo tiene campos (p. ej. «renombrar»): vale el texto de sus campos.
			t = Array.prototype.map.call( td.querySelectorAll( 'input[type="text"], input[type="search"], input[type="number"], input[type="date"], input:not([type])' ), function ( i ) {
				return i.value;
			} ).join( ' ' ).replace( /\s+/g, ' ' ).trim();
			if ( '' === t ) {
				t = Array.prototype.map.call( td.querySelectorAll( 'select' ), function ( sel ) {
					return sel.selectedIndex > -1 && sel.value ? sel.options[ sel.selectedIndex ].text : '';
				} ).join( ' ' ).replace( /\s+/g, ' ' ).trim(); // Una celda con solo desplegables: el texto de la opción elegida.
			}
		}
		return /^[—–-]$/.test( t ) ? '' : t; // Un guion solo es «sin dato»: los vacíos van siempre al final.
	}

	function textoCabecera( th ) {
		var c = th.cloneNode( true );
		Array.prototype.forEach.call( c.querySelectorAll( '.screen-reader-text, .asde-orden__flecha' ), function ( n ) {
			n.parentNode.removeChild( n );
		} );
		return ( c.textContent || '' ).replace( /\s+/g, ' ' ).trim();
	}

	// «1.234,50 €» → 1234.5; null si no es un número.
	function aNumero( v, atributo ) {
		var t = String( v ).replace( /[\s€%$]/g, '' ).replace( /^\+/, '' ).replace( /[−–]/, '-' ); // Signo menos Unicode incluido.
		if ( '' === t ) {
			return null;
		}
		if ( atributo ) {
			return /^-?\d+([.,]\d+)?$/.test( t ) ? parseFloat( t.replace( ',', '.' ) ) : null;
		}
		if ( /^-?\d{1,3}(\.\d{3})+(,\d+)?$/.test( t ) ) {
			return parseFloat( t.replace( /\./g, '' ).replace( ',', '.' ) );
		}
		if ( /^-?\d{1,3}(,\d{3})+\.\d+$/.test( t ) ) { // Idioma inglés: 1,234.50
			return parseFloat( t.replace( /,/g, '' ) );
		}
		return /^-?\d+([.,]\d+)?$/.test( t ) ? parseFloat( t.replace( ',', '.' ) ) : null;
	}

	// «25/12/2026 18:30» → 202612251830; null si no es una fecha.
	function aFecha( v ) {
		var m = /^(\d{1,2})\/(\d{1,2})\/(\d{4})(?:\D+(\d{1,2}):(\d{2}))?/.exec( String( v ).trim() );
		if ( ! m ) {
			return null;
		}
		return ( ( parseInt( m[ 3 ], 10 ) * 100 + parseInt( m[ 2 ], 10 ) ) * 100 + parseInt( m[ 1 ], 10 ) ) * 10000 + ( m[ 4 ] ? parseInt( m[ 4 ], 10 ) * 100 + parseInt( m[ 5 ], 10 ) : 0 );
	}

	function filasDatos( tabla ) {
		return Array.prototype.filter.call( tabla.querySelectorAll( ':scope > tbody > tr' ), function ( tr ) {
			return ! esDetalle( tr );
		} );
	}

	// Columnas de la tabla: etiqueta, si ordena, si filtra, tipo de dato y valores distintos.
	Grid.prototype.columnas = function () {
		var tabla = this.tabla;
		var cab = tabla.tHead && 1 === tabla.tHead.rows.length ? tabla.tHead.rows[ 0 ] : null;
		var cols = [];
		if ( ! cab ) {
			return cols;
		}
		var simple = Array.prototype.every.call( cab.cells, function ( th ) {
			return th.colSpan < 2 && th.rowSpan < 2;
		} );
		if ( ! simple ) {
			return cols;
		}
		var filas = filasDatos( tabla );
		Array.prototype.forEach.call( cab.cells, function ( th, idx ) {
			var etiqueta = textoCabecera( th );
			var valores = filas.map( function ( tr ) {
				return textoCelda( tr.cells[ idx ] );
			} );
			var conAtributo = filas.some( function ( tr ) {
				return tr.cells[ idx ] && tr.cells[ idx ].hasAttribute( 'data-valor' );
			} );
			var llenos = valores.filter( function ( v ) {
				return '' !== v;
			} );
			// El valor de una celda con data-valor se lee como atributo (punto decimal); el de las demás, como texto visible.
			var esNum = function ( tr ) {
				var td = tr.cells[ idx ];
				var v = textoCelda( td );
				return '' === v || null !== aNumero( v, !! td && td.hasAttribute( 'data-valor' ) );
			};
			var oculta = window.getComputedStyle && 'none' === window.getComputedStyle( th ).display;
			var util = '' !== etiqueta && llenos.length > 0 && ! oculta;
			var tipo = 'texto';
			if ( llenos.length && filas.every( esNum ) ) {
				tipo = 'num';
			} else if ( llenos.length && llenos.every( function ( v ) {
				return null !== aFecha( v );
			} ) ) {
				tipo = 'fecha';
			}
			var distintos = [];
			llenos.forEach( function ( v ) {
				if ( distintos.indexOf( v ) < 0 ) {
					distintos.push( v );
				}
			} );
			cols.push( {
				idx: idx,
				th: th,
				etiqueta: etiqueta,
				valores: valores,
				tipo: tipo,
				atributo: conAtributo,
				distintos: distintos,
				ordena: util && ! th.hasAttribute( 'data-sin-orden' ) && ! tabla.hasAttribute( 'data-asde-sin-orden' ),
				filtra: util && ! th.hasAttribute( 'data-sin-filtro' ) && ! tabla.hasAttribute( 'data-asde-sin-filtro' )
			} );
		} );
		return cols;
	};

	// Se llama al arrancar y cada vez que cambian las filas: prepara cabeceras ordenables y cuadro de filtros.
	Grid.prototype.preparar = function () {
		var self = this;
		var filas = filasDatos( this.tabla );
		var primera = ! this.inicial;
		filas.forEach( function ( tr, i ) {
			if ( ! tr.hasAttribute( 'data-asde-orig' ) ) {
				self.nuevas = ( self.nuevas || 0 ) + 1;
				tr.setAttribute( 'data-asde-orig', String( primera ? i : 1000000 + self.nuevas ) ); // El orden original: las filas que llegan después, al final.
			}
		} );
		this.inicial = true;
		this.cols = this.columnas();
		if ( filas.length < 2 ) {
			this.quitarPanel();
			return;
		}
		this.ordenables();
		if ( this.tabla.hasAttribute( 'data-asde-sin-filtro' ) ) {
			this.quitarPanel(); // Una tabla sin filtro (editor, celdas con campos) no lleva el cuadro «Filtrar…».
			return;
		}
		this.panel();
	};

	Grid.prototype.ordenables = function () {
		var self = this;
		this.cols.forEach( function ( c ) {
			var th = c.th;
			if ( ! c.ordena || th.querySelector( 'button.asde-grid-orden' ) ) {
				return;
			}
			var boton = document.createElement( 'button' );
			boton.type = 'button';
			boton.className = 'asde-orden asde-grid-orden';
			while ( th.firstChild ) {
				boton.appendChild( th.firstChild );
			}
			var flecha = document.createElement( 'span' );
			flecha.className = 'asde-orden__flecha';
			flecha.setAttribute( 'aria-hidden', 'true' );
			flecha.textContent = '↕';
			boton.appendChild( document.createTextNode( ' ' ) );
			boton.appendChild( flecha );
			th.appendChild( boton );
			th.setAttribute( 'aria-sort', 'none' );
			boton.addEventListener( 'click', function () {
				var actual = th.getAttribute( 'aria-sort' );
				self.ordenarPor( c.idx, 'none' === actual ? 'ascending' : ( 'ascending' === actual ? 'descending' : 'none' ) );
			} );
		} );
	};

	Grid.prototype.ordenarPor = function ( idx, dir ) {
		var col = null;
		this.cols.forEach( function ( c ) {
			if ( c.idx === idx ) {
				col = c;
			}
			var th = c.th;
			if ( th.hasAttribute( 'aria-sort' ) ) {
				th.setAttribute( 'aria-sort', c.idx === idx ? dir : 'none' );
				var f = th.querySelector( '.asde-orden__flecha' );
				var b = th.querySelector( 'button.asde-grid-orden' );
				if ( f ) {
					f.textContent = c.idx === idx && 'none' !== dir ? ( 'ascending' === dir ? '▲' : '▼' ) : '↕';
				}
				if ( b ) {
					b.classList.toggle( 'is-active', c.idx === idx && 'none' !== dir );
				}
			}
		} );
		if ( ! col ) {
			return;
		}
		var grupos = this.grupos( true );
		var claves = grupos.map( function ( g, i ) {
			var tr = g[ 0 ];
			var texto = textoCelda( tr.cells[ idx ] );
			var v;
			if ( 'none' === dir ) {
				v = parseFloat( tr.getAttribute( 'data-asde-orig' ) ) || 0;
			} else if ( 'num' === col.tipo ) {
				v = aNumero( texto, !! tr.cells[ idx ] && tr.cells[ idx ].hasAttribute( 'data-valor' ) );
			} else if ( 'fecha' === col.tipo ) {
				v = aFecha( texto );
			} else {
				v = '' === texto ? null : normalizar( texto );
			}
			return { g: g, i: i, v: v };
		} );
		var desc = 'descending' === dir;
		claves.sort( function ( a, b ) {
			if ( null === a.v || null === b.v ) {
				return null === a.v && null === b.v ? a.i - b.i : ( null === a.v ? 1 : -1 ); // Los vacíos, siempre al final.
			}
			var r = 'texto' === col.tipo && 'none' !== dir ? String( a.v ).localeCompare( String( b.v ), undefined, { numeric: true } ) : a.v - b.v;
			return ( desc ? -r : r ) || a.i - b.i;
		} );
		var cuerpo = this.tabla.tBodies[ 0 ];
		claves.forEach( function ( k ) {
			k.g.forEach( function ( tr ) {
				cuerpo.appendChild( tr );
			} );
		} );
		this.pagina = 1;
		this.pintar();
		if ( this.selOrden ) {
			this.selOrden.value = 'none' === dir ? '' : idx + ':' + ( desc ? 'desc' : 'asc' );
		}
	};

	Grid.prototype.quitarPanel = function () {
		if ( this.detalles && this.detalles.parentNode ) {
			this.detalles.parentNode.removeChild( this.detalles );
		}
		this.detalles = null;
	};

	// El cuadro «Filtrar…»: buscador general + un campo por columna (+ orden para pantallas estrechas).
	Grid.prototype.panel = function () {
		var self = this;
		var previo = this.estado || ( this.estado = { q: '', c: {} } );
		var cols = this.cols.filter( function ( c ) {
			return c.filtra;
		} );
		var abierto = this.detalles ? this.detalles.open : false;
		this.quitarPanel();
		var det = document.createElement( 'details' );
		det.className = 'asde-filtrar';
		det.open = abierto;
		var sum = document.createElement( 'summary' );
		sum.textContent = asdeT( 'Filter…' );
		this.contador = document.createElement( 'span' );
		this.contador.className = 'asde-filtrar__cuenta';
		sum.appendChild( this.contador );
		det.appendChild( sum );
		var caja = document.createElement( 'div' );
		caja.className = 'asde-filtrar__campos';
		var campo = function ( etiqueta, control ) {
			var l = document.createElement( 'label' );
			var t = document.createElement( 'span' );
			t.textContent = etiqueta;
			l.appendChild( t );
			l.appendChild( control );
			caja.appendChild( l );
		};
		var buscar = document.createElement( 'input' );
		buscar.type = 'search';
		buscar.autocomplete = 'off';
		buscar.value = previo.q;
		buscar.addEventListener( 'input', function () {
			previo.q = buscar.value;
			self.filtrar();
		} );
		buscar.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault();
			}
		} );
		campo( asdeT( 'Search' ), buscar );
		cols.forEach( function ( c ) {
			var lista = 'lista' === c.th.getAttribute( 'data-filtro' ) || ( 'texto' !== c.th.getAttribute( 'data-filtro' ) && 'texto' === c.tipo && c.distintos.length > 1 && c.distintos.length <= 8 && c.distintos.every( function ( v ) {
				return v.length <= 40;
			} ) );
			var ctl;
			if ( lista ) {
				ctl = document.createElement( 'select' );
				var todos = document.createElement( 'option' );
				todos.value = '';
				todos.textContent = asdeT( 'All' );
				ctl.appendChild( todos );
				c.distintos.slice().sort( function ( a, b ) {
					return String( a ).localeCompare( String( b ), undefined, { numeric: true } );
				} ).forEach( function ( v ) {
					var o = document.createElement( 'option' );
					o.value = v;
					o.textContent = v;
					ctl.appendChild( o );
				} );
				ctl.addEventListener( 'change', function () {
					previo.c[ c.idx ] = { v: ctl.value, lista: true };
					self.filtrar();
				} );
			} else {
				ctl = document.createElement( 'input' );
				ctl.type = 'search';
				ctl.autocomplete = 'off';
				ctl.addEventListener( 'input', function () {
					previo.c[ c.idx ] = { v: ctl.value, lista: false };
					self.filtrar();
				} );
				ctl.addEventListener( 'keydown', function ( e ) {
					if ( 'Enter' === e.key ) {
						e.preventDefault();
					}
				} );
			}
			var guardado = previo.c[ c.idx ];
			if ( guardado && ( ! lista || c.distintos.indexOf( guardado.v ) > -1 ) ) {
				ctl.value = guardado.v;
			}
			campo( c.etiqueta, ctl );
		} );
		// Orden para las pantallas estrechas (las cabeceras no se ven cuando la tabla pasa a tarjetas).
		var ordenables = this.cols.filter( function ( c ) {
			return c.ordena;
		} );
		this.selOrden = null;
		if ( ordenables.length ) {
			var so = document.createElement( 'select' );
			var o0 = document.createElement( 'option' );
			o0.value = '';
			o0.textContent = '—';
			so.appendChild( o0 );
			ordenables.forEach( function ( c ) {
				[ 'asc', 'desc' ].forEach( function ( d ) {
					var o = document.createElement( 'option' );
					o.value = c.idx + ':' + d;
					o.textContent = asdeT( 'Sort by %1$s (%2$s)', c.etiqueta.toLowerCase(), 'asc' === d ? asdeT( 'ascending' ) : asdeT( 'descending' ) );
					so.appendChild( o );
				} );
			} );
			so.addEventListener( 'change', function () {
				var p = so.value.split( ':' );
				self.ordenarPor( p.length > 1 ? parseInt( p[ 0 ], 10 ) : ( ordenables[ 0 ].idx ), '' === so.value ? 'none' : ( 'desc' === p[ 1 ] ? 'descending' : 'ascending' ) );
			} );
			var l = document.createElement( 'label' );
			l.className = 'asde-filtrar__orden';
			var t = document.createElement( 'span' );
			t.textContent = asdeT( 'Sort by' );
			l.appendChild( t );
			l.appendChild( so );
			caja.appendChild( l );
			this.selOrden = so;
		}
		var limpiar = document.createElement( 'button' );
		limpiar.type = 'button';
		limpiar.className = 'button asde-button-secundario asde-filtrar__limpiar';
		limpiar.textContent = asdeT( 'Clear filters' );
		limpiar.addEventListener( 'click', function () {
			self.estado = { q: '', c: {} };
			self.panel();
			self.filtrar();
		} );
		caja.appendChild( limpiar );
		det.appendChild( caja );
		this.tabla.parentNode.insertBefore( det, this.tabla );
		this.detalles = det;
		this.filtrar( true );
	};

	// Aplica el estado de los filtros: marca las filas que no coinciden (clase asde-grid-filtrada) y vuelve a pintar.
	Grid.prototype.filtrar = function ( sinPintar ) {
		var est = this.estado || { q: '', c: {} };
		var palabras = normalizar( est.q ).split( /\s+/ ).filter( Boolean );
		var cols = this.cols || [];
		var activos = Object.keys( est.c ).filter( function ( k ) {
			return '' !== est.c[ k ].v;
		} ).length + ( palabras.length ? 1 : 0 );
		var visibles = 0;
		var total = 0;
		this.grupos( true ).forEach( function ( g ) {
			var tr = g[ 0 ];
			var textos = cols.length ? cols.map( function ( c ) {
				return normalizar( textoCelda( tr.cells[ c.idx ] ) );
			} ) : [ normalizar( textoCelda( tr ) ) ];
			var todo = textos.join( ' ' );
			var coincide = palabras.every( function ( p ) {
				return todo.indexOf( p ) > -1;
			} ) && Object.keys( est.c ).every( function ( k ) {
				var f = est.c[ k ];
				if ( '' === f.v ) {
					return true;
				}
				var t = textos[ parseInt( k, 10 ) ] || '';
				return f.lista ? t === normalizar( f.v ) : t.indexOf( normalizar( f.v ) ) > -1;
			} );
			if ( ! tr.hasAttribute( 'hidden' ) ) { // Las filas que oculta otro script no cuentan.
				total++;
				visibles += coincide ? 1 : 0;
			}
			g.forEach( function ( fila ) {
				fila.classList.toggle( 'asde-grid-filtrada', ! coincide );
			} );
		} );
		if ( this.contador ) {
			this.contador.textContent = activos ? ' · ' + visibles + ' / ' + total : '';
		}
		if ( true !== sinPintar ) {
			this.pagina = 1;
			this.pintar();
		}
	};

	function cambiarTamano( n ) {
		if ( OPCIONES.indexOf( n ) < 0 ) {
			return;
		}
		porPagina = n;
		grids.forEach( function ( g ) {
			g.pagina = 1;
			g.pintar();
		} );
		// Se recuerda para la próxima vez (en todos los listados).
		if ( config.ajax && config.nonce && window.fetch ) {
			var datos = new window.URLSearchParams();
			datos.set( 'action', 'asde_ap_por_pagina' );
			datos.set( 'nonce', config.nonce );
			datos.set( 'por_pagina', n );
			window.fetch( config.ajax, { method: 'POST', credentials: 'same-origin', body: datos } ).catch( function () {} );
		}
	}

	function iniciar( raiz ) {
		Array.prototype.forEach.call( ( raiz || document ).querySelectorAll( 'table[data-asde-paginar]' ), function ( tabla ) {
			if ( tabla.asdeGrid ) {
				return;
			}
			var g = new Grid( tabla );
			tabla.asdeGrid = g;
			grids.push( g );
			g.preparar();
			g.pintar();
		} );
		// Las tablas que ya no están en la página (la lista se ha vuelto a cargar) se olvidan.
		grids = grids.filter( function ( g ) {
			if ( document.body.contains( g.tabla ) ) {
				return true;
			}
			if ( g.caja.parentNode ) {
				g.caja.parentNode.removeChild( g.caja );
			}
			return false;
		} );
	}

	// Una fila que cambia (se añade, se oculta) vuelve a pintar la tabla; otro script puede pedirlo con «asde:grid».
	var pendiente = null;
	function revisar() {
		if ( pendiente ) {
			return;
		}
		pendiente = window.setTimeout( function () {
			pendiente = null;
			iniciar( document );
			grids.forEach( function ( g ) {
				var firma = g.tabla.tBodies.length + ':' + g.tabla.querySelectorAll( ':scope > tbody > tr' ).length;
				if ( firma !== g.firma ) {
					g.preparar();
					g.pintar();
				}
			} );
		}, 60 );
	}

	function arrancar() {
		iniciar( document );
		if ( window.MutationObserver ) {
			new window.MutationObserver( function ( cambios ) {
				// Los cambios de nuestras propias barras y de las clases de fila no cuentan.
				var util = cambios.some( function ( c ) {
					return 'childList' === c.type && ! ( c.target.classList && c.target.classList.contains( 'asde-grid-paginas' ) );
				} );
				if ( util ) {
					revisar();
				}
			} ).observe( document.body, { childList: true, subtree: true } );
		}
		document.addEventListener( 'asde:grid', revisar );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', arrancar );
	} else {
		arrancar();
	}
}() );
