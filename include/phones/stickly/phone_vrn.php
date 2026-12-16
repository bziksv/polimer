<?php
$polimerStickyPhoneEng = (string)tplvar('phone_bottom_one');
$polimerStickyPhoneStr = (string)tplvar('phone_bottom_two');
?>
<table class="f_phone-table" style="border-collapse: separate;border-spacing: 5px;line-height: 17px;text-align: left;">
    <tr>
        <td style="padding: unset; vertical-align: middle; white-space: nowrap;"><?= tplvar('phone_top', true);?></td>
        <td style="padding: unset;">
            <div>
                <p style="margin:0;">
                    <a href="tel:<?=tel($polimerStickyPhoneEng)?>" class="phone_engineer"><?= tplvar('phone_top_one', true);?></a>
                </p>
                <p style="margin:0;">Инженерная сантехника</p>
            </div>
            <div style="margin-top: 4px;">
                <p style="margin:0;">
                    <a href="tel:<?=tel($polimerStickyPhoneStr)?>" class="phone_building"><?= tplvar('phone_top_two', true);?></a>
                </p>
                <p style="margin:0;">Строительные материалы</p>
            </div>
        </td>
    </tr>
</table>
