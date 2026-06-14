$(function () {

    $('.dropdown').on('hide.bs.dropdown', function (e) {
        return false;
    });

    $('.dropdown .dropdown-toggle').click(function(){
        $(this).next().toggle();
        $(this).parent().toggleClass('open');
    });

    $.nette.init();




    function changeLocale(locale) {
        $('input, textarea:not(.ckeditor)').filter(function(){
            return $(this).data('translate') == 1 && $(this).data('locale') != locale;
        }).hide();

        $('input, textarea:not(.ckeditor)').filter(function(){
            return $(this).data('translate') == 1 && $(this).data('locale') == locale;
        }).show();

        $('.ckeditor-container').filter(function(){
            return $(this).data('locale') != locale;
        }).hide();

        $('.ckeditor-container').filter(function(){
            return $(this).data('locale') == locale;
        }).show();
    }

    changeLocale($('.locale-switch.active').data('locale'));

    $(document).on('click', '.locale-switch', function(e){
        e.preventDefault();
        var locale = $(this).data('locale');
        changeLocale(locale);
        $('.locale-switch').removeClass('active');
        $(this).addClass('active');
    });

});

function getControlName(control) {
    var locale = $('.locale-switch.active').data('locale');
    var defaultLocale = $('.locale-switch').first().data('defaultlocale');
    if ( locale == defaultLocale )
        return control;
    return control + '_' + locale;
}
