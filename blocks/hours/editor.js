/* OPEN hours block, editor side. ES5, no build step. GPLv2 or later.
   The editor shows a placeholder; the live hours are drawn on the published
   page by assets/hours.js. The list of businesses comes from PHP
   (window.openlhBlock: slug and name only). */
(function (wp) {
  var el = wp.element.createElement;
  var __ = wp.i18n.__;
  var sprintf = wp.i18n.sprintf;
  var be = wp.blockEditor;
  var c = wp.components;
  var data = window.openlhBlock || { businesses: [], settingsUrl: '' };

  function nameOf(slug) {
    for (var i = 0; i < data.businesses.length; i++) {
      if (data.businesses[i].slug === slug) return data.businesses[i].name;
    }
    return '';
  }

  wp.blocks.registerBlockType('open-live-hours/hours', {
    edit: function (props) {
      var a = props.attributes;
      var list = data.businesses;
      var blockProps = be.useBlockProps();
      var setAttributes = props.setAttributes;
      var firstSlug = list.length ? list[0].slug : '';

      // A block with no saved business shows the first connected one. Save
      // that choice, so connecting another business later does not switch it.
      wp.element.useEffect(
        function () {
          if (!a.business && firstSlug) {
            setAttributes({ business: firstSlug });
          }
        },
        [a.business, firstSlug]
      );

      if (!list.length) {
        return el(
          'div',
          blockProps,
          el(
            c.Placeholder,
            { icon: 'clock', label: __('OPEN hours', 'open-live-hours') },
            el('p', null, __('Connect a business in Settings > OPEN first.', 'open-live-hours')),
            data.settingsUrl
              ? el(
                  c.Button,
                  { variant: 'secondary', href: data.settingsUrl },
                  __('Go to Settings > OPEN', 'open-live-hours')
                )
              : null
          )
        );
      }

      var missing = !!a.business && !nameOf(a.business);
      var slug = a.business && !missing ? a.business : list[0].slug;
      var options = missing ? [{ label: __('Pick a business', 'open-live-hours'), value: '' }] : [];
      for (var i = 0; i < list.length; i++) {
        options.push({ label: list[i].name, value: list[i].slug });
      }

      var controls = el(
        be.InspectorControls,
        null,
        el(
          c.PanelBody,
          { title: __('OPEN hours', 'open-live-hours') },
          list.length > 1 || missing
            ? el(c.SelectControl, {
                label: __('Business', 'open-live-hours'),
                value: missing ? '' : slug,
                options: options,
                onChange: function (v) {
                  props.setAttributes({ business: v });
                },
              })
            : null,
          el(c.SelectControl, {
            label: __('Language', 'open-live-hours'),
            value: a.lang || 'site',
            options: [
              { label: __('Site language', 'open-live-hours'), value: 'site' },
              { label: __('Hebrew', 'open-live-hours'), value: 'he' },
              { label: __('English', 'open-live-hours'), value: 'en' },
            ],
            onChange: function (v) {
              props.setAttributes({ lang: v });
            },
          }),
          el(c.RadioControl, {
            label: __('The week', 'open-live-hours'),
            selected: a.week === 'fold' ? 'fold' : 'open',
            options: [
              { label: __('Whole week', 'open-live-hours'), value: 'open' },
              { label: __('Week on tap', 'open-live-hours'), value: 'fold' },
            ],
            onChange: function (v) {
              props.setAttributes({ week: v });
            },
          })
        )
      );

      return el(
        'div',
        blockProps,
        controls,
        el(
          c.Placeholder,
          { icon: 'clock', label: __('OPEN hours', 'open-live-hours') },
          el(
            'p',
            null,
            missing
              ? __('This business is no longer connected. Pick a business.', 'open-live-hours')
              : sprintf(
                  /* translators: %s: the business name */
                  __('Live hours of %s', 'open-live-hours'),
                  nameOf(slug)
                )
          ),
          el('p', null, __('The live hours show on the published page.', 'open-live-hours'))
        )
      );
    },
    save: function () {
      return null;
    },
  });
})(window.wp);
