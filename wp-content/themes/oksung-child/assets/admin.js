( function () {
	var frames = {};

	function on( sel, ev, fn ) {
		document.addEventListener( ev, function ( e ) {
			var t = e.target.closest( sel );
			if ( t ) fn( e, t );
		} );
	}

	function thumbEl( att, size ) {
		var span = document.createElement( 'span' );
		span.className = 'oksung-thumb';
		span.dataset.id = att.id;
		var img = document.createElement( 'img' );
		var s = att.sizes && att.sizes[ size ];
		img.src = s ? s.url : att.url;
		span.appendChild( img );
		return span;
	}

	on( '.oksung-row-add', 'click', function ( e, btn ) {
		e.preventDefault();
		var table = document.querySelector( '.oksung-rows[data-row="' + btn.dataset.target + '"]' );
		var tbody = table && table.querySelector( 'tbody' );
		if ( ! tbody ) return;
		var row = tbody.querySelector( 'tr' ).cloneNode( true );
		row.querySelectorAll( 'input,select' ).forEach( function ( el ) { el.value = ''; } );
		tbody.appendChild( row );
	} );

	on( '.oksung-row-del', 'click', function ( e, btn ) {
		e.preventDefault();
		var tbody = btn.closest( 'tbody' );
		if ( tbody.querySelectorAll( 'tr' ).length > 1 ) btn.closest( 'tr' ).remove();
	} );

	on( '.oksung-pick-image', 'click', function ( e, btn ) {
		e.preventDefault();
		var wrap = btn.closest( '.oksung-image' );
		if ( ! frames.image ) {
			frames.image = wp.media( { title: '이미지 선택', button: { text: '선택' }, multiple: false } );
		}
		frames.image.off( 'select' ).on( 'select', function () {
			var att = frames.image.state().get( 'selection' ).first().toJSON();
			wrap.querySelector( 'input[type=hidden]' ).value = att.id;
			var prev = wrap.querySelector( '.oksung-image-preview' );
			prev.textContent = '';
			prev.appendChild( thumbEl( att, 'medium' ) );
		} ).open();
	} );

	on( '.oksung-clear-image', 'click', function ( e, btn ) {
		e.preventDefault();
		var wrap = btn.closest( '.oksung-image' );
		wrap.querySelector( 'input[type=hidden]' ).value = '';
		wrap.querySelector( '.oksung-image-preview' ).textContent = '';
	} );

	on( '.oksung-pick-gallery', 'click', function ( e, btn ) {
		e.preventDefault();
		var wrap = btn.closest( '.oksung-gallery' );
		if ( ! frames.gallery ) {
			frames.gallery = wp.media( { title: '갤러리 선택', button: { text: '선택' }, multiple: true } );
		}
		var frame = frames.gallery;
		frame.off( 'select' ).on( 'select', function () {
			var ids = [];
			var prev = wrap.querySelector( '.oksung-gallery-previews' );
			prev.textContent = '';
			frame.state().get( 'selection' ).each( function ( m ) {
				var att = m.toJSON();
				ids.push( att.id );
				prev.appendChild( thumbEl( att, 'thumbnail' ) );
			} );
			wrap.querySelector( 'input[type=hidden]' ).value = ids.join( ',' );
		} );
		frame.off( 'open' ).on( 'open', function () {
			var sel = frame.state().get( 'selection' );
			sel.reset();
			( wrap.querySelector( 'input[type=hidden]' ).value.split( ',' ) || [] ).forEach( function ( id ) {
				id = parseInt( id, 10 );
				if ( id ) sel.add( wp.media.attachment( id ) );
			} );
		} );
		frame.open();
	} );
} )();
