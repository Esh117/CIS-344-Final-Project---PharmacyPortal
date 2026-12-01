<?php $pageTitle='Process Sale'; include __DIR__.'/_header.php'; ?>
<section class="panel"><h2>Process a Sale</h2><p>A successful sale records the sale and reduces inventory in one database transaction. The sale amount is unit price multiplied by quantity sold.</p>
<?php if(!empty($saleSuccess)): ?><p class="notice">Sale processed successfully. The sales record was created and inventory was reduced.</p><?php endif; ?>
<form method="post" action="index.php?action=processSale"><label for="prescription_id">Prescription ID</label><input id="prescription_id" type="number" name="prescription_id" min="1" required><label for="quantity_sold">Quantity sold</label><input id="quantity_sold" type="number" name="quantity_sold" min="1" required><button type="submit">Process Sale</button></form></section>
<?php include __DIR__.'/_footer.php'; ?>
