import ServerSideRender from '@wordpress/server-side-render';
import { useBlockProps } from '@wordpress/block-editor';
import { Disabled, Notice, Placeholder, Spinner } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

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
 * front end always match. Border, spacing and color styles are applied to the
 * outer wrapper here and skipped in the server render to avoid doubling them.
 *
 * @param {Object}  props
 * @param {string}  props.name       Block name.
 * @param {Object}  props.attributes Block attributes.
 * @param {string}  props.icon       Dashicon for the placeholder.
 * @param {string}  props.label      Block title for the placeholder.
 * @param {boolean} props.ready      Whether enough is configured to render.
 * @param {string}  props.hint       What to fill in when not ready.
 */
export default function Preview( {
	name,
	attributes,
	icon,
	label,
	ready,
	hint,
} ) {
	const blockProps = useBlockProps();

	if ( ! settings.hasToken ) {
		return (
			<div { ...blockProps }>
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
			</div>
		);
	}

	if ( ! ready ) {
		return (
			<div { ...blockProps }>
				<Placeholder
					icon={ icon }
					label={ label }
					instructions={ hint }
				/>
			</div>
		);
	}

	return (
		<div { ...blockProps }>
			<Disabled>
				<ServerSideRender
					block={ name }
					attributes={ attributes }
					skipBlockSupportAttributes
					LoadingResponsePlaceholder={ Loading }
				/>
			</Disabled>
		</div>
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
