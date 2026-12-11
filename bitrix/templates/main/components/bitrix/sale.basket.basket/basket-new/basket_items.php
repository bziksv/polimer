<?if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?
$orderableCount = count($arResult["ITEMS"]["AnDelCanBuy"]);
$orderableQuantity = 0;
$checkedRows = 0;
foreach ($arResult["GRID"]["ROWS"] as $basketRow) {
	if ($basketRow["DELAY"] !== "Y") {
		$orderableQuantity += (float)$basketRow["QUANTITY"];
		$checkedRows++;
	}
}
$basketTrashIcon = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 3h6m-11 4h16m-2 0-.8 12.1A2 2 0 0 1 15.2 21H8.8a2 2 0 0 1-2-1.9L6 7m4 4v6m4-6v6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>
<?echo ShowError($arResult["ERROR_MESSAGE"]);
$polimerStockMessages = function_exists('polimerTakeStockClampMessages') ? polimerTakeStockClampMessages() : [];
if ($normalCount > 0)
{?>

	<div class="basket" data-sessid="<?=bitrix_sessid()?>">
		<?php if ($polimerStockMessages): ?>
		<div class="basket-stock-warning" role="status">
			<?php foreach ($polimerStockMessages as $polimerStockMessage): ?>
			<p><?=htmlspecialcharsbx($polimerStockMessage)?></p>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
<!--		<a href="#" class="check">Проверка наличия на складе</a>-->
		<h1>Корзина</h1>
		<div class="pc__prod-info" style="margin-bottom:20px">
			<div class="bb_col">
               <span><a href="#" class="blue" title="<ul><li>Доставим бесплатно заказы стоимостью выше 30 000 р. по городу.</li><li>Предложение действует при заказе и оплате на сайте или в кассе магазина.</li><li>Максимальный габарит товара 4 м и вес не более 1 тн.</li><li>Доставка осуществляется в течение 1-5 рабочих дней после заказа.</li><li>Для получения товара необходимо при себе иметь паспорт или иной документ, удостоверяющий личность.</li><li>Подъем на этаж не осуществляется.</li><li>Условия действуют по г. Воронеж.</li></ul>">Доставим бесплатно заказы стоимостью выше 30 000 р. по городу*.</a></span>
           </div>
		   <div class="clear"></div>
		</div>
		<div class="basket-toolbar">
			<label class="basket-check">
				<input type="checkbox" class="js-basket-check-all"<?=($checkedRows === $normalCount ? ' checked' : '')?>>
				<span class="basket-check__box"></span>
				<span>Выбрать все</span>
			</label>
			<button type="button" class="basket-toolbar__delete js-basket-delete-checked"<?=($checkedRows === 0 ? ' disabled' : '')?>><?=$basketTrashIcon?><span>Удалить выбранные</span></button>
		</div>
		<div class="list">
			<div class="l-head">
				<div class="lh">Наименование</div>
				<div class="lh">Цена</div>
				<div class="lh">Скидка</div>
				<div class="lh">Кол-во</div>
				<div class="lh">Стоимость</div>
			</div>
			<div class="l-block">

				<? foreach($arResult["GRID"]["ROWS"] as $k => $arItem): ?>
				<div class="l-row cl<?=($arItem["DELAY"] === "Y" ? " is-unchecked" : "")?>" data-basket-id="<?=$arItem["ID"]?>">
					<div class="l-cell check">
						<label class="basket-check" title="Включить в заказ">
							<input type="checkbox" class="js-basket-check" value="<?=$arItem["ID"]?>"<?=($arItem["DELAY"] !== "Y" ? ' checked' : '')?>>
							<span class="basket-check__box"></span>
						</label>
					</div>
					<div class="l-cell img"><span><img src="<?=$arItem['PREVIEW_PICTURE_SRC']?>" alt=""></span></div>
					<div class="l-cell name">
						<a href="<?=$arItem['DETAIL_PAGE_URL']?>" class="plink"><?=$arItem['NAME']?></a>
					</div>
					<div class="l-cell price"><div class="txt pr">Цена</div><span><?=!empty($arItem['FULL_PRICE_FORMATED']) ? $arItem['FULL_PRICE_FORMATED'] : $arItem['PRICE_FORMATED']?></span></div>
					<div class="l-cell sale"><div class="txt sl">Скидка</div><span><?=$arItem['DISCOUNT_PRICE_PERCENT_FORMATED']?></span></div>
					<div class="l-cell quan">
						<div class="txt qn">Кол-во</div>
						<div class="quantity" id="<?=$arItem['ID']?>">
							<a class="minus" data-ratio="<?=$arItem['MEASURE_RATIO']?>" href="javascript:void(0);" onclick="basketMinus(<?=$arItem['AVAILABLE_QUANTITY']?>,$('.quantity#<?=$arItem['ID']?> input').val(),<?=$arItem['ID']?>, <?=$arItem['MEASURE_RATIO']?>)"></a>
							<input type="text" onblur="inputQuntly(<?=$arItem['AVAILABLE_QUANTITY']?>,this.value,<?=$arItem['ID']?>)" limit-count="<?=$arItem['AVAILABLE_QUANTITY']?>" value="<?=$arItem['QUANTITY']?>"/>
							<a class="plus" data-ratio="<?=$arItem['MEASURE_RATIO']?>" href="javascript:void(0)" onclick="basketPlus(<?=$arItem['AVAILABLE_QUANTITY']?>,$('.quantity#<?=$arItem['ID']?> input').val(),<?=$arItem['ID']?>, <?=$arItem['MEASURE_RATIO']?>)"></a>
						</div>
					</div>
					<div class="l-cell cost"><div class="txt ct">Стоимость</div><span><?=$arItem["SUM"]?></span></div>
					<div class="l-cell del"><button type="button" class="basket-del-btn js-basket-delete" data-id="<?=$arItem["ID"]?>" title="Удалить" aria-label="Удалить товар"><?=$basketTrashIcon?></button></div>
				</div>
				<? endforeach; ?>


			</div>
		</div>


		<div class="options">
			<a href="javascript:void(0)" onclick="return deleteBasket();" class="clear_basket">Очистить корзину</a>
			<a href="/catalog/" class="continue_shopping">Продолжить покупки</a>
			<div class="promo cl">
                <span>Активировать промокод:</span>
                <input type="text" id="coupon" name="COUPON" value="">
                <a class="apply bx_bt_button bx_big" href="javascript:void(0)" onclick="setCupon()" title="Нажмите для применения нового купона">Применить</a>
            </div>

			<a href="javascript:void(0)" class="checkout_wr show-popup" data-id="oneclickcart">Купить в один клик</a>
			<?if ($orderableCount > 0):?>
			<a href="<?=$arParams['PATH_TO_ORDER']?>" class="checkout">Оформить заказ</a>
			<?else:?>
			<span class="checkout checkout--disabled" title="Отметьте товары, которые хотите заказать">Оформить заказ</span>
			<?endif;?>
			<div class="total">
				<div class="t-row t-sale cl">
					<div class="line"></div>
					<div class="name">Общая скидка:</div>
					<div class="value"><span><?=$arResult['DISCOUNT_PRICE_ALL_FORMATED']?></span></div>
				</div>
				<div class="t-row cl t-quan">
					<div class="line"></div>
					<div class="name">Общее кол-во товаров:</div>
					<div class="value"><span><?=$orderableQuantity?></span> шт.</div>
				</div>
				<div class="t-row cl t-cost">
					<div class="line"></div>
					<div class="name">Общая стоимость:</div>
					<div class="value"><span><?=$arResult["allSum_FORMATED"]?></span></div>
				</div>
			</div>
		</div>
		<noindex><p></p></noindex>
	</div><!--end::basket-->

<?}
else
{?>
	<div id="basket_items_list">
		<table>
			<tbody>
			<tr>
				<td colspan="<?=$numCells?>" style="text-align:center">
					<div class=""><?=GetMessage("SALE_NO_ITEMS");?></div>
				</td>
			</tr>
			</tbody>
		</table>
	</div>
<?}?>
