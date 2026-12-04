(function (blocks, blockEditor, element, components, data, apiFetch, __) {
	var el = element.createElement;
	var useState = element.useState;
	var useEffect = element.useEffect;
	var useBlockProps = blockEditor.useBlockProps;
	var SelectControl = components.SelectControl;
	var TextControl = components.TextControl;

	blocks.registerBlockType("interactive-polish-map/map", {
		title: "Interactive Polish Map",
		icon: "location-alt",
		category: "widgets",

		attributes: {
			size: {
				type: "integer",
				default: 400,
			},
			menu: {
				type: "string",
				default: "hide",
			},
			id: {
				type: "integer",
				default: 0,
			},
			hideEmpty: {
				type: "boolean",
				default: false,
			},
		},

		example: {
			attributes: {
				size: 400,
				menu: "hide",
			},
		},
		edit: function (props) {
			var size = props.attributes.size;
			var menu = props.attributes.menu;
			var mapId = props.attributes.id || 0;
			var state = useState([]);
			var maps = state[0];
			useEffect(function () {
				var mounted = true;
				apiFetch({
					path: "/interactive-polish-map/v1/maps",
				}).then(function (result) {
					if (mounted) {
						state[1](result || []);
					}
				});
				return function () {
					mounted = false;
				};
			}, []);
			var options = [
				{
					value: 0,
					label: __("Default Map", "interactive-polish-map"),
				},
			];
			maps.forEach(function (map) {
				var isDefault = !!map.default;
				var title = map.title;
				if (title && typeof title === "object") {
					title = title.rendered || title.raw || "";
				}
				title = String(title || "")
					.replace(/<[^>]*>/g, "")
					.trim();
				options.push({
					value: map.id,
					label:
						(isDefault
							? __("Default Map", "interactive-polish-map")
							: title || "#" + map.id) +
						" #" +
						map.id,
				});
			});

			function setSize(value) {
				props.setAttributes({
					size: Number(value),
				});
			}

			function setMenu(value) {
				props.setAttributes({
					menu: value === undefined ? "hide" : value,
				});
			}

			function setMapId(value) {
				var newId = Number(value);
				var updates = { id: newId };
				if (newId) {
					/**
					 * picking a map copies its settings into the block
					 */
					var map = maps.find(function (m) {
						return Number(m.id) === newId;
					});
					if (map) {
						updates.size = map.size ? Number(map.size) : size;
						updates.menu = map.menu ? map.menu : menu;
						if (
							map.hide_empty !== undefined &&
							map.hide_empty !== null
						) {
							updates.hideEmpty = !!Number(map.hide_empty);
						}
					}
				}
				props.setAttributes(updates);
			}

			function setHideEmpty(value) {
				props.setAttributes({
					hideEmpty: !!value,
				});
			}

			return el(
				"div",
				useBlockProps(),
				el(SelectControl, {
					label: __("Map", "interactive-polish-map"),
					value: mapId,
					options: options,
					onChange: (value) => {
						setMapId(value);
					},
					help:
						mapId === 0
							? __(
									"Uses the Default Map, or the first published map.",
									"interactive-polish-map",
								)
							: "",
				}),
				el(TextControl, {
					label: __("Map Size", "interactive-polish-map"),
					value: size,
					type: "number",
					onChange: (value) => {
						setSize(value);
					},
				}),
				el(SelectControl, {
					label: __(
						"Choose Voivodeships List Position",
						"interactive-polish-map",
					),
					value: menu,
					options: [
						{
							value: "hide",
							label: __("Hidden", "interactive-polish-map"),
						},
						{
							value: "left",
							label: __("On left", "interactive-polish-map"),
						},
						{
							value: "right",
							label: __("On right", "interactive-polish-map"),
						},
						{
							value: "before",
							label: __("Before", "interactive-polish-map"),
						},
						{
							value: "after",
							label: __("After", "interactive-polish-map"),
						},
						{
							value: "after-two-columns",
							label: __(
								"After two columns",
								"interactive-polish-map",
							),
						},
						{
							value: "after-three-columns",
							label: __(
								"After three columns",
								"interactive-polish-map",
							),
						},
					],
					onChange: (menu) => {
						setMenu(menu);
					},
				}),
				el(components.CheckboxControl, {
					label: __(
						"Hide voivodeships without link on the map",
						"interactive-polish-map",
					),
					checked: !!props.attributes.hideEmpty,
					onChange: (value) => {
						setHideEmpty(value);
					},
				}),
			);
		},

		save: function (props) {
			var blockProps = useBlockProps.save();
			var id = props.attributes.id || 0;
			var hideEmpty = props.attributes.hideEmpty ? ' hide-empty="1"' : "";
			var shortcode =
				"[interactive-polish-map" +
				(id ? ' id="' + id + '"' : "") +
				' size="' +
				props.attributes.size +
				'" menu="' +
				props.attributes.menu +
				'"' +
				hideEmpty +
				"]";
			return el("div", blockProps, shortcode);
		},
	});
})(
	window.wp.blocks,
	window.wp.blockEditor,
	window.wp.element,
	window.wp.components,
	window.wp.data,
	window.wp.apiFetch,
	wp.i18n.__,
);
