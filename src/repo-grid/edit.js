import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, RangeControl, SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Preview, { hasUsername } from '../shared/preview';
import { Toggles, UsernameControl } from '../shared/controls';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const { username, source, count, columns } = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Repositories', 'wpgh-blocks' ) }>
					<UsernameControl
						value={ username }
						onChange={ ( value ) =>
							setAttributes( { username: value } )
						}
					/>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Show', 'wpgh-blocks' ) }
						value={ source }
						options={ [
							{
								value: 'pinned',
								label: __(
									'Pinned repositories',
									'wpgh-blocks'
								),
							},
							{
								value: 'stars',
								label: __( 'Most starred', 'wpgh-blocks' ),
							},
							{
								value: 'recent',
								label: __( 'Recently updated', 'wpgh-blocks' ),
							},
						] }
						help={
							source === 'pinned'
								? __(
										'The repositories pinned on the GitHub profile (up to 6).',
										'wpgh-blocks'
									)
								: __(
										'Public repositories the user owns, excluding forks.',
										'wpgh-blocks'
									)
						}
						onChange={ ( value ) =>
							setAttributes( { source: value } )
						}
					/>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Number of repositories', 'wpgh-blocks' ) }
						min={ 1 }
						max={ source === 'pinned' ? 6 : 30 }
						value={ count }
						onChange={ ( value ) =>
							setAttributes( { count: value } )
						}
					/>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Columns', 'wpgh-blocks' ) }
						help={ __(
							'Columns collapse automatically on small screens.',
							'wpgh-blocks'
						) }
						min={ 1 }
						max={ 4 }
						value={ columns }
						onChange={ ( value ) =>
							setAttributes( { columns: value } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Card display', 'wpgh-blocks' ) }>
					<Toggles
						attributes={ attributes }
						setAttributes={ setAttributes }
						items={ [
							[
								'showDescription',
								__( 'Show description', 'wpgh-blocks' ),
							],
							[
								'showTopics',
								__( 'Show topics', 'wpgh-blocks' ),
							],
							[
								'showLanguage',
								__( 'Show language', 'wpgh-blocks' ),
							],
							[ 'showStars', __( 'Show stars', 'wpgh-blocks' ) ],
							[ 'showForks', __( 'Show forks', 'wpgh-blocks' ) ],
							[
								'showUpdated',
								__( 'Show last updated', 'wpgh-blocks' ),
							],
						] }
					/>
				</PanelBody>
			</InspectorControls>
			<Preview
				name={ metadata.name }
				attributes={ attributes }
				setAttributes={ setAttributes }
				icon={ metadata.icon }
				label={ metadata.title }
				ready={ hasUsername( username ) }
				hint={ __(
					'Enter a GitHub username in the sidebar.',
					'wpgh-blocks'
				) }
			/>
		</>
	);
}
