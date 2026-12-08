import { InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Preview, { hasUsername } from '../shared/preview';
import { Toggles, UsernameControl } from '../shared/controls';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const { username, chart, maxLanguages, exclude } = attributes;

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
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Chart', 'wpgh-blocks' ) }
						value={ chart }
						options={ [
							{
								value: 'bar',
								label: __( 'Stacked bar', 'wpgh-blocks' ),
							},
							{
								value: 'donut',
								label: __( 'Donut', 'wpgh-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { chart: value } )
						}
					/>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Languages to show', 'wpgh-blocks' ) }
						help={ __(
							'The rest are grouped as “Other”.',
							'wpgh-blocks'
						) }
						min={ 1 }
						max={ 12 }
						value={ maxLanguages }
						onChange={ ( value ) =>
							setAttributes( { maxLanguages: value } )
						}
					/>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Leave out', 'wpgh-blocks' ) }
						help={ __(
							'Comma-separated, e.g. HTML, CSS, Jupyter Notebook',
							'wpgh-blocks'
						) }
						value={ exclude }
						onChange={ ( value ) =>
							setAttributes( { exclude: value } )
						}
					/>
					<Toggles
						attributes={ attributes }
						setAttributes={ setAttributes }
						items={ [
							[
								'showLegend',
								__( 'Show legend', 'wpgh-blocks' ),
							],
							[
								'showPercent',
								__( 'Show percentages', 'wpgh-blocks' ),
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
