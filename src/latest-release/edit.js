import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Preview from '../shared/preview';
import { isRepo, RepoControl, Toggles } from '../shared/controls';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const { repo, showNotes, showButton, buttonText } = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Release', 'wpgh-blocks' ) }>
					<RepoControl
						value={ repo }
						onChange={ ( value ) =>
							setAttributes( { repo: value } )
						}
					/>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Release notes', 'wpgh-blocks' ) }
						value={ showNotes }
						options={ [
							{
								value: 'collapsed',
								label: __(
									'Collapsed (click to expand)',
									'wpgh-blocks'
								),
							},
							{
								value: 'full',
								label: __( 'Shown in full', 'wpgh-blocks' ),
							},
							{
								value: 'none',
								label: __( 'Hidden', 'wpgh-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { showNotes: value } )
						}
					/>
					<Toggles
						attributes={ attributes }
						setAttributes={ setAttributes }
						items={ [
							[
								'showAssets',
								__( 'List downloadable files', 'wpgh-blocks' ),
							],
							[
								'showButton',
								__( 'Show release button', 'wpgh-blocks' ),
							],
						] }
					/>
					{ showButton && (
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Button text', 'wpgh-blocks' ) }
							value={ buttonText }
							placeholder={ __( 'View release', 'wpgh-blocks' ) }
							onChange={ ( value ) =>
								setAttributes( { buttonText: value } )
							}
						/>
					) }
				</PanelBody>
			</InspectorControls>
			<Preview
				name={ metadata.name }
				attributes={ attributes }
				setAttributes={ setAttributes }
				icon={ metadata.icon }
				label={ metadata.title }
				ready={ isRepo( repo ) }
				hint={ __(
					'Enter a repository such as WordPress/gutenberg in the sidebar.',
					'wpgh-blocks'
				) }
			/>
		</>
	);
}
