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
	const {
		username,
		layout,
		showAvatar,
		avatarSize,
		avatarShape,
		showButton,
		buttonText,
	} = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Profile', 'wpgh-blocks' ) }>
					<UsernameControl
						value={ username }
						onChange={ ( value ) =>
							setAttributes( { username: value } )
						}
					/>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Layout', 'wpgh-blocks' ) }
						value={ layout }
						options={ [
							{
								value: 'horizontal',
								label: __(
									'Avatar beside text',
									'wpgh-blocks'
								),
							},
							{
								value: 'vertical',
								label: __( 'Avatar above text', 'wpgh-blocks' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { layout: value } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Avatar', 'wpgh-blocks' ) }>
					<Toggles
						attributes={ attributes }
						setAttributes={ setAttributes }
						items={ [
							[
								'showAvatar',
								__( 'Show avatar', 'wpgh-blocks' ),
							],
						] }
					/>
					{ showAvatar && (
						<>
							<RangeControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'Size (px)', 'wpgh-blocks' ) }
								min={ 32 }
								max={ 240 }
								value={ avatarSize }
								onChange={ ( value ) =>
									setAttributes( { avatarSize: value } )
								}
							/>
							<SelectControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'Shape', 'wpgh-blocks' ) }
								value={ avatarShape }
								options={ [
									{
										value: 'circle',
										label: __( 'Circle', 'wpgh-blocks' ),
									},
									{
										value: 'rounded',
										label: __( 'Rounded', 'wpgh-blocks' ),
									},
									{
										value: 'square',
										label: __( 'Square', 'wpgh-blocks' ),
									},
								] }
								onChange={ ( value ) =>
									setAttributes( { avatarShape: value } )
								}
							/>
						</>
					) }
				</PanelBody>
				<PanelBody title={ __( 'Details', 'wpgh-blocks' ) }>
					<Toggles
						attributes={ attributes }
						setAttributes={ setAttributes }
						items={ [
							[ 'showBio', __( 'Show bio', 'wpgh-blocks' ) ],
							[
								'showDetails',
								__(
									'Show company, location and website',
									'wpgh-blocks'
								),
							],
							[
								'showCounts',
								__(
									'Show followers and repositories',
									'wpgh-blocks'
								),
							],
							[
								'showButton',
								__( 'Show profile button', 'wpgh-blocks' ),
							],
						] }
					/>
					{ showButton && (
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Button text', 'wpgh-blocks' ) }
							value={ buttonText }
							placeholder={ __(
								'Follow on GitHub',
								'wpgh-blocks'
							) }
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
				ready={ hasUsername( username ) }
				hint={ __(
					'Enter a GitHub username in the sidebar.',
					'wpgh-blocks'
				) }
			/>
		</>
	);
}
