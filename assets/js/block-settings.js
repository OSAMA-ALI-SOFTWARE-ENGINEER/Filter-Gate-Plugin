/**
 * FilterGate - Block Editor Script
 *
 * @package FilterGate
 */

(function () {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const {
		PanelBody,
		SelectControl,
		RangeControl,
		ToggleControl,
		CheckboxControl,
		Placeholder,
		Spinner,
	} = wp.components;
	const { createElement: el, Fragment, useState } = wp.element;
	const ServerSideRender = wp.serverSideRender;

	// Category Selector Component
	const CategorySelector = ({ categories, selected, onChange }) => {
		const [isOpen, setIsOpen] = useState(false);

		if (!categories || categories.length === 0) {
			return el('p', {}, 'No categories available.');
		}

		return el(
			'div',
			{ className: 'filtergate-category-select' },
			el(
				'div',
				{
					className: 'filtergate-selected-categories',
					onClick: () => setIsOpen(!isOpen),
					style: {
						padding: '8px 12px',
						border: '1px solid #8c8f94',
						borderRadius: '2px',
						cursor: 'pointer',
						minHeight: '36px',
						background: '#fff',
					},
				},
				selected && selected.length > 0
					? selected.map((catId) => {
						const cat = categories.find((c) => c.id === catId);
						return el(
							'span',
							{
								key: catId,
								style: {
									display: 'inline-flex',
									alignItems: 'center',
									background: '#0073aa',
									color: '#fff',
									padding: '2px 8px',
									borderRadius: '3px',
									marginRight: '4px',
									marginBottom: '4px',
									fontSize: '12px',
								},
							},
							cat ? cat.name : `Category ${catId}`,
							el(
								'button',
								{
									type: 'button',
									onClick: (e) => {
										e.stopPropagation();
										onChange(selected.filter((id) => id !== catId));
									},
									style: {
										background: 'none',
										border: 'none',
										color: '#fff',
										cursor: 'pointer',
										marginLeft: '4px',
										padding: '0 2px',
									},
								},
								'×'
							)
						);
					})
					: el(
						'span',
						{ style: { color: '#757575' } },
						'Click to select categories...'
					)
			),
			isOpen &&
			el(
				'div',
				{
					style: {
						border: '1px solid #8c8f94',
						borderTop: 'none',
						padding: '8px',
						maxHeight: '200px',
						overflowY: 'auto',
						background: '#fff',
					},
				},
				categories.map((cat) =>
					el(CheckboxControl, {
						key: cat.id,
						label: `${cat.name} (${cat.count})`,
						checked: selected && selected.includes(cat.id),
						onChange: (isChecked) => {
							if (isChecked) {
								onChange([...(selected || []), cat.id]);
							} else {
								onChange((selected || []).filter((id) => id !== cat.id));
							}
						},
					})
				)
			)
		);
	};

	// Register Block
	registerBlockType('filtergate/filter', {
		edit: function (props) {
			const { attributes, setAttributes } = props;
			const blockProps = useBlockProps();

			const categories = window.filterGateData?.categories || [];
			const postTypes = window.filterGateData?.postTypes || ['post'];

			// Show placeholder if no categories selected
			const hasCategories =
				attributes.includedCategories &&
				attributes.includedCategories.length > 0;

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Categories', initialOpen: true },
						el(
							'p',
							{
								style: {
									fontSize: '12px',
									color: '#666',
									marginBottom: '12px',
								},
							},
							'Select which categories to include in the filter. Only posts from these categories will be searchable.'
						),
						el(CategorySelector, {
							categories: categories,
							selected: attributes.includedCategories || [],
							onChange: (selected) =>
								setAttributes({ includedCategories: selected }),
						})
					),
					el(
						PanelBody,
						{ title: 'Settings', initialOpen: false },
						el(SelectControl, {
							label: 'Post Type',
							value: attributes.postType || 'post',
							options: postTypes.map((type) => ({
								label: type.charAt(0).toUpperCase() + type.slice(1),
								value: type,
							})),
							onChange: (value) => setAttributes({ postType: value }),
						}),
						el(SelectControl, {
							label: 'Display Style',
							value: attributes.displayStyle || 'grid',
							options: [
								{ label: 'Grid', value: 'grid' },
								{ label: 'List', value: 'list' },
							],
							onChange: (value) => setAttributes({ displayStyle: value }),
						}),
						el(RangeControl, {
							label: 'Posts Per Page',
							value: attributes.postsPerPage || 12,
							min: 3,
							max: 50,
							onChange: (value) => setAttributes({ postsPerPage: value }),
						})
					),
					el(
						PanelBody,
						{ title: 'Visibility', initialOpen: false },
						el(ToggleControl, {
							label: 'Show Search Box',
							checked: attributes.showSearch === true || attributes.showSearch === undefined,
							onChange: (value) => setAttributes({ showSearch: Boolean(value) }),
						}),
						el(ToggleControl, {
							label: 'Show Category Filter',
							checked: attributes.showCategoryFilter === true || attributes.showCategoryFilter === undefined,
							onChange: (value) =>
								setAttributes({ showCategoryFilter: Boolean(value) }),
						})
					)
				),
				el(
					'div',
					blockProps,
					!hasCategories
						? el(
							Placeholder,
							{
								icon: 'filter',
								label: 'FilterGate',
								instructions:
									'Select categories from the block settings panel to configure this filter.',
							}
						)
						: el(
							'div',
							{
								style: {
									padding: '20px',
									background: '#f0f0f0',
									border: '1px solid #ddd',
									borderRadius: '4px',
								},
							},
							el(
								'div',
								{
									style: {
										display: 'flex',
										alignItems: 'center',
										marginBottom: '10px',
									},
								},
								el('span', {
									className: 'dashicons dashicons-filter',
									style: { marginRight: '8px' },
								}),
								el(
									'strong',
									{},
									'FilterGate'
								)
							),
							el(
								'p',
								{ style: { margin: '0', color: '#666' } },
								`Configured with ${attributes.includedCategories.length} category(s). `,
								attributes.showSearch && 'Search enabled. ',
								attributes.showCategoryFilter && 'Category filter enabled.'
							)
						)
				)
			);
		},
		save: function () {
			// Server-side rendering
			return null;
		},
	});
})();
