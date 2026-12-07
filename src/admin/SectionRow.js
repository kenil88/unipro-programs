import { createElement, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import MediaPicker from './MediaPicker';

/**
 * One repeater row: collapsible card with reorder, drag and remove.
 *
 * @param {Object}   props
 * @param {Object}   props.section     Row data.
 * @param {number}   props.index       Position.
 * @param {number}   props.total       Row count.
 * @param {boolean}  props.isDragging  Whether this row is being dragged.
 * @param {Function} props.onChange    Update fields.
 * @param {Function} props.onRemove    Remove row.
 * @param {Function} props.onMove      Move to index.
 * @param {Function} props.onDragStart Drag start.
 * @param {Function} props.onDragEnd   Drag end.
 * @param {Function} props.onDropOn    Drop on this row.
 */
export default function SectionRow( {
	section,
	index,
	total,
	isDragging,
	onChange,
	onRemove,
	onMove,
	onDragStart,
	onDragEnd,
	onDropOn,
} ) {
	const [ draggable, setDraggable ] = useState( false );
	const [ isOver, setIsOver ] = useState( false );
	const bodyId = `unipro-section-body-${ section.key }`;
	const titleMissing = section.title.trim() === '';
	const label = section.title.trim() || __( '(Untitled section)', 'unipro' );

	const classes = [
		'unipro-section',
		section.open ? 'is-open' : '',
		isDragging ? 'is-dragging' : '',
		isOver ? 'is-over' : '',
		titleMissing ? 'is-incomplete' : '',
	]
		.filter( Boolean )
		.join( ' ' );

	return (
		<li
			className={ classes }
			draggable={ draggable }
			onDragStart={ ( e ) => {
				e.dataTransfer.effectAllowed = 'move';
				e.dataTransfer.setData( 'text/plain', String( index ) );
				onDragStart();
			} }
			onDragEnd={ () => {
				setDraggable( false );
				setIsOver( false );
				onDragEnd();
			} }
			onDragOver={ ( e ) => {
				e.preventDefault();
				e.dataTransfer.dropEffect = 'move';
				if ( ! isOver ) {
					setIsOver( true );
				}
			} }
			onDragLeave={ () => setIsOver( false ) }
			onDrop={ ( e ) => {
				e.preventDefault();
				setIsOver( false );
				onDropOn();
			} }
		>
			<div className="unipro-section__head">
				<span
					className="unipro-section__handle"
					title={ __( 'Drag to reorder', 'unipro' ) }
					aria-hidden="true"
					onMouseDown={ () => setDraggable( true ) }
					onMouseUp={ () => setDraggable( false ) }
				>
					⋮⋮
				</span>
				<span className="unipro-section__num">{ index + 1 }</span>
				<button
					type="button"
					className="unipro-section__toggle"
					aria-expanded={ section.open }
					aria-controls={ bodyId }
					onClick={ () => onChange( { open: ! section.open } ) }
				>
					<span className="unipro-section__label">{ label }</span>
					{ section.image_url && <span className="unipro-badge">{ __( 'Image', 'unipro' ) }</span> }
					{ titleMissing && <span className="unipro-badge unipro-badge--warn">{ __( 'Needs title', 'unipro' ) }</span> }
					<span className="unipro-section__chevron" aria-hidden="true" />
				</button>
				<div className="unipro-section__actions">
					<button
						type="button"
						className="unipro-icon-btn"
						onClick={ () => onMove( index - 1 ) }
						disabled={ index === 0 }
						aria-label={ sprintf( /* translators: %s: section title. */ __( 'Move "%s" up', 'unipro' ), label ) }
					>
						↑
					</button>
					<button
						type="button"
						className="unipro-icon-btn"
						onClick={ () => onMove( index + 1 ) }
						disabled={ index === total - 1 }
						aria-label={ sprintf( /* translators: %s: section title. */ __( 'Move "%s" down', 'unipro' ), label ) }
					>
						↓
					</button>
					<button
						type="button"
						className="unipro-icon-btn unipro-icon-btn--danger"
						onClick={ onRemove }
						aria-label={ sprintf( /* translators: %s: section title. */ __( 'Remove "%s"', 'unipro' ), label ) }
					>
						×
					</button>
				</div>
			</div>

			{ section.open && (
				<div className="unipro-section__body" id={ bodyId }>
					<div className="unipro-section__fields">
						<div className={ 'unipro-field' + ( titleMissing ? ' has-warning' : '' ) }>
							<label htmlFor={ `${ bodyId }-title` }>{ __( 'Title', 'unipro' ) }</label>
							<input
								id={ `${ bodyId }-title` }
								type="text"
								value={ section.title }
								maxLength={ 200 }
								onChange={ ( e ) => onChange( { title: e.target.value } ) }
							/>
							{ titleMissing && (
								<p className="unipro-field__msg">{ __( 'Add a title so visitors can scan the page.', 'unipro' ) }</p>
							) }
						</div>
						<div className="unipro-field">
							<label htmlFor={ `${ bodyId }-desc` }>{ __( 'Description', 'unipro' ) }</label>
							<textarea
								id={ `${ bodyId }-desc` }
								rows={ 5 }
								value={ section.description }
								onChange={ ( e ) => onChange( { description: e.target.value } ) }
							/>
							<p className="unipro-field__msg">{ __( 'Plain text. Blank lines start new paragraphs.', 'unipro' ) }</p>
						</div>
					</div>
					<MediaPicker
						imageId={ section.image_id }
						imageUrl={ section.image_url }
						onSelect={ ( id, url ) => onChange( { image_id: id, image_url: url } ) }
						onRemove={ () => onChange( { image_id: 0, image_url: '' } ) }
					/>
				</div>
			) }
		</li>
	);
}
