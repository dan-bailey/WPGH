import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, RangeControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Preview, { hasUsername } from '../shared/preview';
import { CheckboxGroup, Toggles, UsernameControl } from '../shared/controls';
import metadata from './block.json';

const EVENT_TYPES = [
	[ 'push', __( 'Pushes', 'wpgh-blocks' ) ],
	[ 'pr', __( 'Pull requests and reviews', 'wpgh-blocks' ) ],
	[ 'issue', __( 'Issues and comments', 'wpgh-blocks' ) ],
	[ 'release', __( 'Releases', 'wpgh-blocks' ) ],
	[ 'create', __( 'New repositories, branches and tags', 'wpgh-blocks' ) ],
	[ 'fork', __( 'Forks', 'wpgh-blocks' ) ],
	[ 'star', __( 'Stars', 'wpgh-blocks' ) ],
];

export default function Edit( { attributes, setAttributes } ) {
	const { username, count, eventTypes } = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'wpgh-blocks' ) }>
					<UsernameControl
						value={ username }
						onChange={ ( value ) =>
							setAttributes( { username: value } )
						}
					/>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Number of items', 'wpgh-blocks' ) }
						min={ 1 }
						max={ 30 }
						value={ count }
						onChange={ ( value ) =>
							setAttributes( { count: value } )
						}
					/>
					<CheckboxGroup
						label={ __( 'Include', 'wpgh-blocks' ) }
						value={ eventTypes }
						options={ EVENT_TYPES }
						onChange={ ( value ) =>
							setAttributes( { eventTypes: value } )
						}
					/>
					<Toggles
						attributes={ attributes }
						setAttributes={ setAttributes }
						items={ [
							[ 'showIcons', __( 'Show icons', 'wpgh-blocks' ) ],
							[
								'showTime',
								__( 'Show how long ago', 'wpgh-blocks' ),
							],
						] }
					/>
					<p className="components-base-control__help">
						{ __(
							'GitHub keeps public activity for 90 days.',
							'wpgh-blocks'
						) }
					</p>
				</PanelBody>
			</InspectorControls>
			<Preview
				name={ metadata.name }
				attributes={ attributes }
				setAttributes={ setAttributes }
				icon={ metadata.icon }
				label={ metadata.title }
				ready={ hasUsername( username ) && eventTypes.length > 0 }
				hint={ __(
					'Enter a GitHub username and choose at least one kind of activity.',
					'wpgh-blocks'
				) }
			/>
		</>
	);
}
