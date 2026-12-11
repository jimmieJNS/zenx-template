<div class="row">
    <div id="uploadListText" class="col-12">
        <div class="mb-3"><?php echo TEXT_MODAL_UPLOAD_CSV_FILE; ?></div>
    </div>
</div>
<form enctype="multipart/form-data" id="uploadListForm" method="POST">
    <div class="row mt-2">
        <div class="col-6">
            <label class="mr-sm-2"
                   for="inlineFormCustomSelect"><?php echo TEXT_MODAL_UPLOAD_CSV_FILE_IDENTIFIER; ?></label>
            <select class="custom-select mr-sm-2" id="fileIdentifier">
                <option>Choose...</option>
                <option value="upc">UPC</option>
                <option selected value="model">Model</option>
                <option value="barcode">Barcode</option>
            </select>
        </div>
        <div class="col-6">
            <div class="form-group">
                <label for="file">File: </label>
                <input type="file" class="form-control-file" id="file" name="file">
            </div>
        </div>
        <div class="col-12 mt-2">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="first_row">
                <label class="form-check-label" for="first_row"><?php echo TEXT_MODAL_FIRST_ROW_HEADERS; ?></label>
            </div>
        </div>
    </div>


    <div id="uploadListButtonRow" class="row text-center">
        <div class="col-12 mt-5"><a class="controlButton processCSV" id="processCSV"><i class="fas fa-paper-plane"></i> <?php echo TEXT_MODAL_BUTTON_PROCESS_CSV; ?></a></div>
    </div>
</form>