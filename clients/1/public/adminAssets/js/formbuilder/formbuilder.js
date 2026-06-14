$(function(){

    $.ajaxSetup({
        success: function(data){
            if(data.redirect){
                $.get(data.redirect);
            }
            if(data.snippets){
                for (var snippet in data.snippets){
                    $('#'+snippet).append(data.snippets[snippet]);
                }
            }
        }
    });

    $.extend($.expr[":"], {
        val: function(elem, index, match) {
            return $(elem).val() == match[3];
        }
    });

    function hideNames()
    {
        $('.input-name').parents('.form-group').hide();
    }

    hideNames();

    $('.form-inputs a').click(function(event){
        event.preventDefault();
        var type = $(this).data('type');
        var controlName = $('.form-builder').data('name');
        var inputName = prompt("Zadejte název formulářového prvku : ");

        if(inputName === '')
            return;

        if($("input.input-name:val('"+inputName+"')").length){
            alert('Formulářový prvek s tímto názvem již existuje. Zvolte jiný název.');
            return;
        }

        $.get('?do='+controlName+'-normalize&'+controlName+'-value='+inputName, function(normalized){
            if($("input.input-name:val('"+normalized+"')").length){
                alert('Formulářový prvek s tímto názvem již existuje. Zvolte jiný název.');
                return;
            }

            if(typeof(inputName) == 'string')
                $.get('?do='+controlName+'-form-submit&addInput=addInput&type='+type+'&name='+inputName);
        })
    });

    $(document).on('click', '.input-head', function(){
        var inputSettings = $(this).siblings('.input-settings');
        if($(inputSettings).is(':hidden')){
            $(inputSettings).slideDown(200).addClass('input-settings-opened');
        }
        else{
            $(inputSettings).slideUp(200).removeClass('input-settings-opened');
        }
    });

    $(document).on('click', '.input>.input-head>.input-delete', function(){
        $(this).parents('.input').remove();
    });

    $('.input>.input-settings').hide();

    $('.created-inputs>#snippet-'+$('.form-builder').data('name')+'-').sortable();
    $('.inputValues').sortable();

    $(document).on('keyup', 'input.input-label', function() {
        var text = $(this).val();
        $(this).parents('.input').children('.input-head').children('.input-name').text(text);
    }).on('blur', 'input.input-label', function(){
            var controlName = $('.form-builder').data('name');
            var inputName = $(this).parents('.input-tab-content').find('.input-name');
        $.get('?do='+controlName+'-normalize&'+controlName+'-value='+$(this).val(), function(normalized){
            if(normalized.length){
                $(inputName).val(normalized);
            }
        })
    });

    $(document).on('click', '.input-tab', function(){
        if($(this).hasClass('active')){
            return;
        }
        var tab = $(this).data('tab');
        var activeTab = $(this).siblings('.active').data('tab');
        $(this).parent('.input-tabs').siblings('.input-tab-content'+'.'+activeTab).removeClass('input-settings-active-tab').hide();
        $(this).parent('.input-tabs').siblings('.input-tab-content'+'.'+tab).addClass('input-settings-active-tab').show();
        $(this).addClass('active');
        $(this).siblings('.active').removeClass('active');
    });

    $(document).on('click', 'a.addValidation', function(event){
        event.preventDefault();
        var controlName = $('.form-builder').data('name');
        var rule = $(this).parents('.input-group').find('select').val();
        var inputName = $(this).parentsUntil('.input').find('.input-name').val();
        var self = $(this);
        $.get($(this).attr('href')+'&'+controlName+'-rule='+rule+'&'+controlName+'-inputName='+inputName, function(result){
            $(self).parentsUntil('.input').find('.validationRules').append(result);
        });
    });

    $(document).on('click', '.rule-delete', function(){
        $(this).parents('.rule-container').remove();
    });

    $(document).on('click', '.value-delete', function(){
        $(this).parents('.value-container').remove();
    });

    $(document).on('click', 'a.addValue', function(event){
        event.preventDefault();
        var controlName = $('.form-builder').data('name');
        var inputName = $(this).parentsUntil('.input').find('.input-name').val();
        var self = $(this);
        $.get($(this).attr('href')+'&'+controlName+'-inputName='+inputName, function(result){
            $(self).parentsUntil('.input').find('.inputValues').append(result);
        });
    });


    $(document).on('click', '.formbuilder-form input[type=submit]', function(){
        $(this).addClass('formbuilder-form-clickedSubmit');
    });

    $(document).on('submit', '.formbuilder-form', function(event){
        event.preventDefault();
        var button = $(".formbuilder-form-clickedSubmit");
        button.removeClass('formbuilder-form-clickedSubmit');
        $.get(this.action, $(this).serialize()+"&"+$(button).attr("name")+"="+$(button).val(), function(result){
            if(button.attr("name") == 'preview'){
                    if(result.snippets){
                        for (var snippet in result.snippets){
                            if(snippet == 'snippet-'+$('.form-builder').data('name')+'-')
                                continue;
                            $('#'+snippet).html(result.snippets[snippet]);
                        }
                }
            }else{
                if(result.redirect){
                    window.location.href = result.redirect;
                }
                if(result.snippets){
                    for (var snippet in result.snippets){
                        if(snippet == 'snippet-'+$('.form-builder').data('name')+'-flash'){
                            $('#'+snippet).html(result.snippets[snippet]);
                        }
                    }
                }
            }
        });
    });

    $(this).ajaxStop(function(){
        $('.input>.input-settings:not(.input-settings-opened)').hide();
        $('.input-tab-content:not(.input-settings-active-tab)').hide();
        $('.created-inputs>#snippet-'+$('.form-builder').data('name')+'-').sortable();
        $('.inputValues').sortable();
        hideNames();
    });
});
