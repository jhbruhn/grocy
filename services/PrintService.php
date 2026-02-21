<?php

namespace Grocy\Services;

use DateTime;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\Printer;

class PrintService extends BaseService
{
	public function printShoppingList(bool $printHeader, array $lines): array
	{
		$printer = self::getPrinterHandle();
		if ($printer === false)
		{
			throw new \Exception('Unable to connect to printer');
		}

		if ($printHeader)
		{
			self::printHeader($printer);
		}

		foreach ($lines as $line)
		{
			$printer->text($line);
			$printer->feed();
		}

		$printer->feed(3);
		$printer->cut();
		$printer->close();
		return [
			'result' => 'OK'
		];
	}

	public function printRecipe(string $grocycode, string $title, $servings, $calories, $costs, array $items, string $preparation = ''): array
	{
		$printer = self::getPrinterHandle();
		if ($printer === false)
		{
			throw new \Exception('Unable to connect to printer');
		}

		// Title
		$printer->setJustification(Printer::JUSTIFY_CENTER);
		$printer->setTextSize(2, 2);
		$printer->text($title);
		$printer->feed(2);
		$printer->setJustification(Printer::JUSTIFY_LEFT);
		$printer->setTextSize(1, 1);

		if ($servings)
		{
			$printer->text($this->getLocalizationService()->__t("Servings") . ": " . $servings);
			$printer->feed();
		}
		if ($calories && $calories > 0)
		{
			$printer->text($calories . " " . GROCY_ENERGY_UNIT . " " . $this->getLocalizationService()->__t("per serving"));
			$printer->feed();
		}
		if ($costs)
		{
			$printer->text($this->getLocalizationService()->__t("Costs") . ": " . number_format($costs, 2) . " " . GROCY_CURRENCY);
			$printer->feed();
		}

		$lastIngredientGroup = null;
		$lastProductGroup = null;

		foreach ($items as $item)
		{
			if (isset($item['ingredient_group']) && $item['ingredient_group'] !== $lastIngredientGroup)
			{
				$printer->feed();
				$printer->setEmphasis(true);
				$printer->text($item['ingredient_group']);
				$printer->setEmphasis(false);
				$printer->feed();
				$lastIngredientGroup = $item['ingredient_group'];
				$lastProductGroup = null; 
			}

			if (isset($item['product_group']) && $item['product_group'] !== $lastProductGroup)
			{
				$indent = isset($item['ingredient_group']) && $item['ingredient_group'] ? "  " : "";
				$printer->setEmphasis(true);
				$printer->text($indent . $item['product_group']);
				$printer->setEmphasis(false);
				$printer->feed();
				$lastProductGroup = $item['product_group'];
			}

			$indent = "";
			if (isset($item['ingredient_group']) && $item['ingredient_group'])
			{
				$indent .= "  ";
			}
			if (isset($item['product_group']) && $item['product_group'])
			{
				$indent .= "  ";
			}

			$printer->text($indent . "- " . $item['text']);
			$printer->feed();

			if (isset($item['note']) && !empty($item['note']))
			{
				$printer->text($indent . "    " . $item['note']);
				$printer->feed();
			}
		}

		if ($preparation != '')
		{
			$printer->feed(2);
			$printer->setEmphasis(true);
			$printer->text($this->getLocalizationService()->__t("Preparation"));
			$printer->setEmphasis(false);
			$printer->feed();
			$printer->text($preparation);
		}

		$printer->feed(2);
		$printer->setJustification(Printer::JUSTIFY_CENTER);
		$printer->qrcode($grocycode, Printer::QR_ECLEVEL_L, 5);
		$printer->text($grocycode);

		$printer->feed(3);
		$printer->cut();
		$printer->close();

		return [
			'result' => 'OK'
		];
	}

	private static function getPrinterHandle()
	{
		if (GROCY_TPRINTER_IS_NETWORK_PRINTER)
		{
			$connector = new NetworkPrintConnector(GROCY_TPRINTER_IP, GROCY_TPRINTER_PORT);
		}
		else
		{
			$connector = new FilePrintConnector(GROCY_TPRINTER_CONNECTOR);
		}
		return new Printer($connector);
	}

	private static function printHeader(Printer $printer)
	{
		$date = new DateTime();
		$dateFormatted = $date->format('d/m/Y H:i');

		$printer->setJustification(Printer::JUSTIFY_CENTER);
		$printer->selectPrintMode(Printer::MODE_DOUBLE_WIDTH);
		$printer->setTextSize(4, 4);
		$printer->setReverseColors(true);
		$printer->text('Grocy');
		$printer->setJustification();
		$printer->setTextSize(1, 1);
		$printer->setReverseColors(false);
		$printer->feed(2);
		$printer->text($dateFormatted);
		$printer->selectPrintMode();
		$printer->feed(2);
	}

	public static function convertHtmlToPlainText(string $html): string
	{
		if (empty($html))
		{
			return '';
		}

		$text = preg_replace('/<\/p>/i', "\n\n", $html);
		$text = preg_replace('/<br\s*\/?>/i', "\n", $text);
		$text = preg_replace('/<\/li>/i', "\n\n", $text);
		$text = preg_replace('/<\/h[1-6]>/i', "\n\n", $text);

		$text = preg_replace('/<li[^>]*>/i', "- ", $text);

		$text = preg_replace_callback('/<ol[^>]*>(.*?)<\/ol>/is', function($matches) {
			$content = $matches[1];
			$items = preg_split('/<li[^>]*>/', $content);
			$result = '';
			$counter = 1;
			foreach ($items as $item) {
				$item = trim($item);
				if (!empty($item)) {
					$result .= $counter . ". " . $item;
					$counter++;
				}
			}
			return $result;
		}, $text);

		$text = strip_tags($text);

		$text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5);

		$text = preg_replace("/[ \t]+/", " ", $text);
		$text = preg_replace("/\n{3,}/", "\n\n", $text);
		$text = trim($text);

		return $text;
	}
}
