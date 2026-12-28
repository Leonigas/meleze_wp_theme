( function ( wp ) {
	var el = wp.element.createElement;
	wp.plugins.registerPlugin( 'copro-lecteurs', {
		render: function () {
			var choix = wp.data.useSelect( function ( select ) {
				return select( 'core/editor' ).getEditedPostAttribute( 'copro_lecteurs' );
			}, [] );
			return el( wp.editor.PluginDocumentSettingPanel, { name: 'copro-lecteurs', title: 'Qui peut lire ?' },
				el( wp.components.RadioControl, {
					label: 'Ce contenu et ses fichiers',
					selected: choix || 'membres',
					options: window.coproLecteurs,
					onChange: function ( v ) {
						wp.data.dispatch( 'core/editor' ).editPost( { copro_lecteurs: v } );
					}
				} )
			);
		}
	} );
} )( window.wp );
