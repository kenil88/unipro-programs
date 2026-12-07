import { createElement, useEffect, useMemo, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import SectionRow from './SectionRow';

let uid = 0;
export const newKey = () => `s${ Date.now().toString( 36 ) }${ ( uid++ ).toString( 36 ) }`;

const YEAR_PATTERN = /^\d{4}-\d{2}$/;

/**
 * Root component.
 *
 * @param {Object}           props
 * @param {Object}           props.initial Initial values from PHP.
 * @param {HTMLInputElement} props.input   Hidden input that is submitted with the post.
 */
export default function App( { initial, input } ) {
	const maxSections = initial.maxSections || 20;

	const [ academicYear, setAcademicYear ] = useState( initial.academicYear || '' );
	const [ duration, setDuration ] = useState( initial.duration || '' );
	const [ sections, setSections ] = useState( () =>
		( initial.sections || [] ).map( ( section ) => ( {
			key: newKey(),
			title: section.title || '',
			description: section.description || '',
			image_id: section.image_id || 0,
			image_url: section.image_url || '',
			open: false,
		} ) )
	);
	const [ touched, setTouched ] = useState( {} );
	const [ dragIndex, setDragIndex ] = useState( null );

	// Mirror state into the hidden field that WordPress submits.
	useEffect( () => {
		input.value = JSON.stringify( {
			academicYear,
			duration,
			sections: sections.map( ( { title, description, image_id: imageId } ) => ( {
				title,
				description,
				image_id: imageId,
			} ) ),
		} );
	}, [ academicYear, duration, sections, input ] );

	const errors = useMemo( () => {
		const result = {};
		if ( ! academicYear.trim() ) {
			result.academicYear = __( 'Academic year is required.', 'unipro' );
		} else if ( ! YEAR_PATTERN.test( academicYear.trim() ) ) {
			result.academicYear = __( 'Use the format 2025-26.', 'unipro' );
		}
		if ( ! duration.trim() ) {
			result.duration = __( 'Duration is required.', 'unipro' );
		}
		return result;
	}, [ academicYear, duration ] );

	const update = ( index, changes ) =>
		setSections( ( list ) => list.map( ( item, i ) => ( i === index ? { ...item, ...changes } : item ) ) );

	const add = () => {
		if ( sections.length >= maxSections ) {
			return;
		}
		setSections( ( list ) => [
			...list.map( ( item ) => ( { ...item, open: false } ) ),
			{ key: newKey(), title: '', description: '', image_id: 0, image_url: '', open: true },
		] );
	};

	const remove = ( index ) => {
		// eslint-disable-next-line no-alert
		if ( window.confirm( __( 'Remove this section?', 'unipro' ) ) ) {
			setSections( ( list ) => list.filter( ( _item, i ) => i !== index ) );
		}
	};

	const move = ( from, to ) => {
		if ( to < 0 || to >= sections.length || from === to ) {
			return;
		}
		setSections( ( list ) => {
			const next = [ ...list ];
			const [ item ] = next.splice( from, 1 );
			next.splice( to, 0, item );
			return next;
		} );
	};

	const setAllOpen = ( open ) => setSections( ( list ) => list.map( ( item ) => ( { ...item, open } ) ) );

	const fieldClass = ( name ) =>
		'unipro-field' + ( touched[ name ] && errors[ name ] ? ' has-error' : '' );

	return (
		<div className="unipro-meta">
			<div className="unipro-card">
				<div className="unipro-card__head">
					<h3>{ __( 'Key facts', 'unipro' ) }</h3>
					<p>{ __( 'Shown on the programme card and the detail page.', 'unipro' ) }</p>
				</div>
				<div className="unipro-grid">
					<div className={ fieldClass( 'academicYear' ) }>
						<label htmlFor="unipro-academic-year">{ __( 'Academic year', 'unipro' ) }</label>
						<input
							id="unipro-academic-year"
							type="text"
							value={ academicYear }
							placeholder="2025-26"
							maxLength={ 40 }
							aria-invalid={ !! ( touched.academicYear && errors.academicYear ) }
							aria-describedby="unipro-academic-year-msg"
							onChange={ ( e ) => setAcademicYear( e.target.value ) }
							onBlur={ () => setTouched( { ...touched, academicYear: true } ) }
						/>
						<p className="unipro-field__msg" id="unipro-academic-year-msg">
							{ touched.academicYear && errors.academicYear
								? errors.academicYear
								: __( 'Format: YYYY-YY', 'unipro' ) }
						</p>
					</div>
					<div className={ fieldClass( 'duration' ) }>
						<label htmlFor="unipro-duration">{ __( 'Duration', 'unipro' ) }</label>
						<input
							id="unipro-duration"
							type="text"
							value={ duration }
							placeholder={ __( '3 Years', 'unipro' ) }
							maxLength={ 40 }
							aria-invalid={ !! ( touched.duration && errors.duration ) }
							aria-describedby="unipro-duration-msg"
							onChange={ ( e ) => setDuration( e.target.value ) }
							onBlur={ () => setTouched( { ...touched, duration: true } ) }
						/>
						<p className="unipro-field__msg" id="unipro-duration-msg">
							{ touched.duration && errors.duration
								? errors.duration
								: __( 'For example: 3 Years', 'unipro' ) }
						</p>
					</div>
				</div>
			</div>

			<div className="unipro-card">
				<div className="unipro-card__head unipro-card__head--row">
					<div>
						<h3>{ __( 'Content sections', 'unipro' ) }</h3>
						<p>
							{ sprintf(
								/* translators: 1: number of sections, 2: maximum. */
								__( '%1$d of %2$d sections. Drag the handle or use the arrows to reorder.', 'unipro' ),
								sections.length,
								maxSections
							) }
						</p>
					</div>
					{ sections.length > 1 && (
						<div className="unipro-toolbar">
							<button type="button" className="unipro-btn unipro-btn--ghost" onClick={ () => setAllOpen( true ) }>
								{ __( 'Expand all', 'unipro' ) }
							</button>
							<button type="button" className="unipro-btn unipro-btn--ghost" onClick={ () => setAllOpen( false ) }>
								{ __( 'Collapse all', 'unipro' ) }
							</button>
						</div>
					) }
				</div>

				{ sections.length === 0 && (
					<div className="unipro-empty">
						<p>{ __( 'No sections yet. Add sections such as Overview, Curriculum or Careers.', 'unipro' ) }</p>
					</div>
				) }

				<ol className="unipro-sections">
					{ sections.map( ( section, index ) => (
						<SectionRow
							key={ section.key }
							section={ section }
							index={ index }
							total={ sections.length }
							isDragging={ dragIndex === index }
							onChange={ ( changes ) => update( index, changes ) }
							onRemove={ () => remove( index ) }
							onMove={ ( to ) => move( index, to ) }
							onDragStart={ () => setDragIndex( index ) }
							onDragEnd={ () => setDragIndex( null ) }
							onDropOn={ () => {
								if ( dragIndex !== null ) {
									move( dragIndex, index );
								}
								setDragIndex( null );
							} }
						/>
					) ) }
				</ol>

				<button
					type="button"
					className="unipro-btn unipro-btn--primary"
					onClick={ add }
					disabled={ sections.length >= maxSections }
				>
					<span aria-hidden="true">+</span> { __( 'Add section', 'unipro' ) }
				</button>
			</div>
		</div>
	);
}
