import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Preview from '../shared/preview';
import { isRepo, RepoControl, Toggles } from '../shared/controls';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Repository', 'wpgh-blocks' ) }>
					<RepoControl
						value={ attributes.repo }
						onChange={ ( value ) =>
							setAttributes( { repo: value } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Display', 'wpgh-blocks' ) }>
					<Toggles
						attributes={ attributes }
						setAttributes={ setAttributes }
						items={ [
							[
								'showOwner',
								__( 'Show owner in title', 'wpgh-blocks' ),
							],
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
								'showLicense',
								__( 'Show license', 'wpgh-blocks' ),
							],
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
				ready={ isRepo( attributes.repo ) }
				hint={ __(
					'Enter a repository such as WordPress/gutenberg in the sidebar.',
					'wpgh-blocks'
				) }
			/>
		</>
	);
}
