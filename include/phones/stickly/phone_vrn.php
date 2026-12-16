<?php
$polimerStickyPhoneEng = (string)tplvar('phone_bottom_one');
$polimerStickyPhoneStr = (string)tplvar('phone_bottom_two');
?>
<div>
	<p><span class="phone-city-code"><?= tplvar('phone_top', true);?></span> <a href="tel:<?=tel($polimerStickyPhoneEng)?>" class="phone_engineer"><?= tplvar('phone_bottom_one', true);?></a></p>
	<p>Инженерная сантехника</p>
</div>
<div>
	<p><span class="phone-city-code"><?= tplvar('phone_top', true);?></span> <a href="tel:<?=tel($polimerStickyPhoneStr)?>" class="phone_building"><?= tplvar('phone_bottom_two', true);?></a></p>
	<p>Строительные материалы</p>
</div>
