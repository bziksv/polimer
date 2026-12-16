<?php
$polimerHeaderPhoneEng = (string)tplvar('phone_bottom_one');
$polimerHeaderPhoneStr = (string)tplvar('phone_bottom_two');
?>
<table style="display: table;border-collapse: separate;border-spacing: 5px;line-height: 17px;text-align: left;">
    <tr>
        <td style="padding: unset; vertical-align: middle;"><?= tplvar('phone_top', true);?></td>
        <td style="padding: unset;">
            <table>
                <tr>
                    <td style="padding: unset;">
                        <a href="tel:<?=tel($polimerHeaderPhoneEng)?>" class="phone_engineer"><?= tplvar('phone_bottom_one', true);?></a>
                    </td>
                </tr>
                <tr>
                    <td style="padding: unset;font-size: 12px;color: #000;">Инженерная сантехника</td>
                </tr>
                <tr>
                    <td style="padding: unset;">
                        <a href="tel:<?=tel($polimerHeaderPhoneStr)?>" class="phone_building"><?= tplvar('phone_bottom_two', true);?></a>
                    </td>
                </tr>
                <tr>
                    <td style="padding: unset;font-size: 12px;color: #000;">Строительные материалы</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
