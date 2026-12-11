<script>
    $(document).ready(function() {
        $('[data-bs-toggle="password"]').each(function () {
            var input = $(this);
            var eye_btn = $(this).parent().find('.input-group-text');
            eye_btn.css('cursor', 'pointer').addClass('input-password-hide');
            eye_btn.on('click', function () {
                if (eye_btn.hasClass('input-password-hide')) {
                    eye_btn.removeClass('input-password-hide').addClass('input-password-show');
                    eye_btn.find('.fa').removeClass('fa-eye').addClass('fa-eye-slash')
                    input.attr('type', 'text');
                } else {
                    eye_btn.removeClass('input-password-show').addClass('input-password-hide');
                    eye_btn.find('.fa').removeClass('fa-eye-slash').addClass('fa-eye')
                    input.attr('type', 'password');
                }
            });
        });
    });
</script>

<div class="row justify-content-center">
    <div id="popupScreenLock" class="col-12 col-md-4 form-group">
        <div class="input-group">
            <input id="screenLockPassword" class="form-control" type="password" data-bs-toggle="password">
            <div class="input-group-append">
                <span class="input-group-text">
        	      <i class="fa fa-eye"></i>
	            </span>
            </div>
        </div>
        <div class="mt-3 mb-5 text-center"><a href="#" class="controlButton screenUnlock" id="screenUnlock"><i class="fas fa-key"></i> <?php echo TEXT_MODAL_BUTTON_UNLOCK; ?></a></div>
    </div>
</div>