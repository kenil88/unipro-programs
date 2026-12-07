import { createElement, useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Optional image chosen from the WordPress media library (wp.media).
 *
 * @param {Object}   props
 * @param {number}   props.imageId  Attachment ID.
 * @param {string}   props.imageUrl Preview URL.
 * @param {Function} props.onSelect Called with (id, url).
 * @param {Function} props.onRemove Remove image.
 */
export default function MediaPicker( { imageId, imageUrl, onSelect, onRemove } ) {
	const frameRef = useRef( null );
	// Keep the latest callback: the frame is created once, but the row index can change after reordering.
	const onSelectRef = useRef( onSelect );
	onSelectRef.current = onSelect;

	const open = () => {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		if ( ! frameRef.current ) {
			frameRef.current = window.wp.media( {
				title: __( 'Choose section image', 'unipro' ),
				button: { text: __( 'Use this image', 'unipro' ) },
				library: { type: 'image' },
				multiple: false,
			} );
			frameRef.current.on( 'select', () => {
				const attachment = frameRef.current.state().get( 'selection' ).first().toJSON();
				const url =
					( attachment.sizes && attachment.sizes.medium && attachment.sizes.medium.url ) || attachment.url;
				onSelectRef.current( attachment.id, url );
			} );
		}
		frameRef.current.open();
	};

	return (
		<div className="unipro-media">
			<span className="unipro-media__label">{ __( 'Image (optional)', 'unipro' ) }</span>
			{ imageId && imageUrl ? (
				<div className="unipro-media__preview">
					<img src={ imageUrl } alt="" />
					<div className="unipro-media__actions">
						<button type="button" className="unipro-btn unipro-btn--ghost" onClick={ open }>
							{ __( 'Replace', 'unipro' ) }
						</button>
						<button type="button" className="unipro-btn unipro-btn--danger-ghost" onClick={ onRemove }>
							{ __( 'Remove', 'unipro' ) }
						</button>
					</div>
				</div>
			) : (
				<button type="button" className="unipro-media__drop" onClick={ open }>
					<span aria-hidden="true">🖼</span>
					{ __( 'Select image', 'unipro' ) }
				</button>
			) }
		</div>
	);
}
