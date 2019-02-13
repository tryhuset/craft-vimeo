/**
 * Craft Vimeo plugin for Craft CMS
 *
 * Vimeo Field JS
 *
 * @author    Thomas Sømoen
 * @copyright Copyright (c) 2019 Thomas Sømoen
 * @link      https://apt.no/
 * @package   CraftVimeo
 * @since     1.0.0CraftVimeoVimeo
 */

 ;(function ( $, window, document, undefined ) {

    var pluginName = "CraftVimeoVimeo",
        defaults = {
        };

    // Plugin constructor
    function Plugin( element, options ) {
        this.element = element;

        this.options = $.extend( {}, defaults, options) ;

        this._defaults = defaults;
        this._name = pluginName;

        this.init();
    }

    Plugin.prototype = {

        init: function(id) {
            var _this = this;

            $(function () {

/* -- _this.options gives us access to the $jsonVars that our FieldType passed down to us */

            });
        }
    };

    // A really lightweight plugin wrapper around the constructor,
    // preventing against multiple instantiations
    $.fn[pluginName] = function ( options ) {
        return this.each(function () {
            if (!$.data(this, "plugin_" + pluginName)) {
                $.data(this, "plugin_" + pluginName,
                new Plugin( this, options ));
            }
        });
    };

})( jQuery, window, document );
