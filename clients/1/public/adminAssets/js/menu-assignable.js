$(document).ready(function () {

    function setSelectWidth() {
        $('.menu-item-selector select').height( $('select').parents('.row').height() - 100);
    }

    setSelectWidth();

    $(document).ajaxSuccess(function () {
        setSelectWidth();
    });

    $(window).resize(function () {
        setSelectWidth();
    });

});
