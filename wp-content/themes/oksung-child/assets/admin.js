( function () {
	function on( sel, ev, fn ) {
		document.addEventListener( ev, function ( e ) {
			var t = e.target.closest( sel );
			if ( t ) fn( e, t );
		} );
	}

	on( '.oksung-row-add', 'click', function ( e, btn ) {
		e.preventDefault();
		var table = btn.previousElementSibling;
		var tbody = table.querySelector( 'tbody' );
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
		wp.media( { title: '이미지 선택', button: { text: '선택' }, multiple: false } )
			.on( 'select', function () {
				var att = this.state().get( 'selection' ).first().toJSON();
				wrap.querySelector( 'input[type=hidden]' ).value = att.id;
				var url = ( att.sizes && att.sizes.medium ) ? att.sizes.medium.url : att.url;
				wrap.querySelector( '.oksung-image-preview' ).innerHTML =
					'<img src="' + url + '" style="max-width:300px">';
			} ).open();
	} );

	on( '.oksung-pick-gallery', 'click', function ( e, btn ) {
		e.preventDefault();
		var wrap = btn.closest( '.oksung-gallery' );
		wp.media( { title: '갤러리 선택', button: { text: '선택' }, multiple: true } )
			.on( 'select', function () {
				var ids = [], html = '';
				this.state().get( 'selection' ).each( function ( m ) {
					var att = m.toJSON();
					ids.push( att.id );
					var url = ( att.sizes && att.sizes.thumbnail ) ? att.sizes.thumbnail.url : att.url;
					html += '<span class="oksung-thumb" data-id="' + att.id +
						'"><img src="' + url + '" style="width:60px;height:60px;object-fit:cover"></span>';
				} );
				wrap.querySelector( 'input[type=hidden]' ).value = ids.join( ',' );
				wrap.querySelector( '.oksung-gallery-previews' ).innerHTML = html;
			} ).open();
	} );
} )();
