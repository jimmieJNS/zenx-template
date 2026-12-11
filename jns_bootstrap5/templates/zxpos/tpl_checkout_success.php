<script>
    $(document).ready(function(){
        $('#cashGiven').focus();
        $('#cashGiven').on("keyup", function() {
            var ordertotal = <?php echo $ototal; ?>;
            var total1 = $('#cashGiven').val() - ordertotal;
            var total = (total1).toFixed(2);
            $('#cashReturn').html(total);
        });
        $('#cashCalc').on("keyup keypress", function(e) {
            var code = e.keyCode || e.which;
            if (code  == 13) {
                e.preventDefault();
                return false;
            }
        });

    });
</script>

<h1>Checkout Success!</h1>

<div id="calculator">
    <div id="orderTotal">Order Total: <strong><?php echo $currencies->format($ototal, 2); ?></strong></div>
    <div id="cashIn">Cash given:
        <form id="cashCalc">
            <input type="text" size="15" name="cashGiven" id="cashGiven"/>

        </form>
    </div>
    <div id="cashOut">Cash Return:<span id="cashReturn"></span></div>
</div>

<div class="mt-3 mb-5 text-center"><a href="posinvoice.php?oID=<?php echo $insert_id; ?>" class="controlButton printInvoice" id="printInvoice" target="_blank"><i class="fas fa-receipt"></i> <?php echo TEXT_MODAL_BUTTON_PRINT_INVOICE; ?></a></div>
