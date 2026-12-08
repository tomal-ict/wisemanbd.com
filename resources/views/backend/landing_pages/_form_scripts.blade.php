<script type="text/javascript">
    $(document).ready(function(){
        function refresh_preview(){
            var opt = $('#product_id option:selected');
            var img = opt.data('img');
            var price = parseFloat(opt.data('price'));
            if(img){
                $('#product_preview').removeClass('d-none');
                $('#preview_img').attr('src', img);
            }
            if(!isNaN(price)){
                $('#preview_price').text('Price: ৳' + price.toFixed(2));
            }
            var discount = parseFloat($('#discount').val());
            if(!isNaN(price) && !isNaN(discount) && discount >= 0 && discount <= 100){
                var after = price - (price * discount / 100);
                $('#discount_preview').text('After ' + discount + '% discount: ৳' + after.toFixed(2));
            }
            else{
                $('#discount_preview').text('');
            }
        }
        $('#product_id').on('change', refresh_preview);
        $('#discount').on('input', refresh_preview);
        $('#product_id').trigger('change');

        function syncTemplateMode(){
            var tpl = $('input[name="template"]:checked').val() || 'classic';
            $('.lp-tpl-card').removeClass('is-selected');
            $('input[name="template"]:checked').closest('.lp-tpl-card').addClass('is-selected');

            if(tpl === 'editorial'){
                $('#classic-fields-wrap').addClass('d-none');
                $('#editorial-fields-wrap').removeClass('d-none');
            } else {
                $('#classic-fields-wrap').removeClass('d-none');
                $('#editorial-fields-wrap').addClass('d-none');
            }
        }

        $(document).on('change', 'input[name="template"]', syncTemplateMode);
        syncTemplateMode();

        $(document).on('click', '.lp-add-row', function(){
            var target = $($(this).data('target'));
            var tplHtml = $('#' + $(this).data('template')).html();
            if(!target.length || !tplHtml) return;
            var nextIdx = Date.now() + Math.floor(Math.random() * 1000);
            target.append(tplHtml.replace(/__IDX__/g, nextIdx));
        });

        $(document).on('click', '.lp-remove-row', function(){
            $(this).closest('.lp-rep-row').remove();
        });
    });
</script>
