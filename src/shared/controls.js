import {
	CheckboxControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

const settings = window.wpghBlocks || {};

/**
 * Text field for a GitHub username, showing the site default as a placeholder.
 *
 * @param {Object}                  props
 * @param {string}                  props.value    Current value.
 * @param {(value: string) => void} props.onChange Change handler.
 */
export function UsernameControl( { value, onChange } ) {
	return (
		<TextControl
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			label={ __( 'GitHub username', 'wpgh-blocks' ) }
			value={ value }
			placeholder={ settings.defaultUsername || 'octocat' }
			help={
				settings.defaultUsername
					? sprintf(
							/* translators: %s: default username from settings. */
							__(
								'Leave blank to use the site default (%s).',
								'wpgh-blocks'
							),
							settings.defaultUsername
						)
					: __(
							'Tip: set a default username under Settings → WPGH Blocks.',
							'wpgh-blocks'
						)
			}
			onChange={ ( next ) => onChange( next.trim().replace( /^@/, '' ) ) }
		/>
	);
}

/**
 * Text field for an "owner/name" repository; also accepts a pasted GitHub URL.
 *
 * @param {Object}                  props
 * @param {string}                  props.value    Current value.
 * @param {(value: string) => void} props.onChange Change handler.
 */
export function RepoControl( { value, onChange } ) {
	return (
		<TextControl
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			label={ __( 'Repository', 'wpgh-blocks' ) }
			value={ value }
			placeholder="owner/repository"
			help={ __(
				'For example WordPress/gutenberg. You can paste a GitHub URL.',
				'wpgh-blocks'
			) }
			onChange={ ( next ) =>
				onChange(
					next
						.trim()
						.replace( /^(https?:\/\/)?(www\.)?github\.com\//i, '' )
						.replace( /\.git$/, '' )
						.split( '/' )
						.slice( 0, 2 )
						.join( '/' )
				)
			}
		/>
	);
}

/**
 * Whether a repo value looks like "owner/name".
 *
 * @param {string} repo Value.
 * @return {boolean} True if usable.
 */
export function isRepo( repo ) {
	return /^[\w.-]+\/[\w.-]+$/.test( repo || '' );
}

/**
 * A run of on/off toggles for boolean attributes.
 *
 * @param {Object}                  props
 * @param {Object}                  props.attributes    Block attributes.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @param {Array}                   props.items         [ attributeName, label ] pairs.
 */
export function Toggles( { attributes, setAttributes, items } ) {
	return items.map( ( [ key, label ] ) => (
		<ToggleControl
			key={ key }
			__nextHasNoMarginBottom
			label={ label }
			checked={ !! attributes[ key ] }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	) );
}

/**
 * Checkboxes that edit an array attribute, keeping the options' order.
 *
 * @param {Object}                    props
 * @param {string}                    props.label    Group label.
 * @param {Array}                     props.value    Selected values.
 * @param {Array}                     props.options  [ value, label ] pairs.
 * @param {(value: string[]) => void} props.onChange Receives the new array.
 */
export function CheckboxGroup( { label, value, options, onChange } ) {
	return (
		<fieldset className="wpgh-checkbox-group">
			<legend>{ label }</legend>
			{ options.map( ( [ key, optionLabel ] ) => (
				<CheckboxControl
					key={ key }
					__nextHasNoMarginBottom
					label={ optionLabel }
					checked={ value.includes( key ) }
					onChange={ ( checked ) =>
						onChange(
							options
								.map( ( [ k ] ) => k )
								.filter( ( k ) =>
									k === key ? checked : value.includes( k )
								)
						)
					}
				/>
			) ) }
		</fieldset>
	);
}
