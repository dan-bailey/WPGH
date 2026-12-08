import ServerSideRender from '@wordpress/server-side-render';
import { useBlockProps } from '@wordpress/block-editor';
import { Disabled, Notice, Placeholder, Spinner } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { BoxPanel, boxStyle } from './box';

const settings = window.wpghBlocks || {};

function Loading() {
	return (
		<div className="wpgh-loading">
			<Spinner />
		</div>
	);
}

/**
 * Editor preview rendered by the block's render.php, so the editor and the
 * front end always match. Box, color and other block styles are applied to
 * the outer wrapper here and skipped in the server render to avoid doubling
 * them. Also adds the Box panel to the block's Styles tab.
 *
 * @param {Object}                  props
 * @param {string}                  props.name          Block name.
 * @param {Object}                  props.attributes    Block attributes.
 * @param {(attrs: Object) => void} props.setAttributes Block attribute setter.
 * @param {string}                  props.icon          Dashicon for the placeholder.
 * @param {string}                  props.label         Block title for the placeholder.
 * @param {boolean}                 props.ready         Whether enough is configured to render.
 * @param {string}                  props.hint          What to fill in when not ready.
 */
export default function Preview( props ) {
	const { attributes, setAttributes } = props;
	const blockProps = useBlockProps( { style: boxStyle( attributes.box ) } );

	return (
		<>
			<BoxPanel box={ attributes.box } setAttributes={ setAttributes } />
			<div { ...blockProps }>
				<PreviewBody { ...props } />
			</div>
		</>
	);
}

function PreviewBody( { name, attributes, icon, label, ready, hint } ) {
	if ( ! settings.hasToken ) {
		return (
			<Placeholder icon={ icon } label={ label }>
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'Add a GitHub token to use WPGH blocks.',
						'wpgh-blocks'
					) }{ ' ' }
					<a href={ settings.settingsUrl }>
						{ __( 'Open settings', 'wpgh-blocks' ) }
					</a>
				</Notice>
			</Placeholder>
		);
	}

	if ( ! ready ) {
		return (
			<Placeholder icon={ icon } label={ label } instructions={ hint } />
		);
	}

	const { box, ...serverAttributes } = attributes;

	return (
		<Disabled>
			<ServerSideRender
				block={ name }
				attributes={ serverAttributes }
				skipBlockSupportAttributes
				LoadingResponsePlaceholder={ Loading }
			/>
		</Disabled>
	);
}

/**
 * Whether a username is available, either on the block or as the site default.
 *
 * @param {string} username Block attribute.
 * @return {boolean} True if the block can render.
 */
export function hasUsername( username ) {
	return !! ( username || settings.defaultUsername );
}
