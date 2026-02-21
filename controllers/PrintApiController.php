<?php

namespace Grocy\Controllers;

use Grocy\Controllers\Users\User;
use Grocy\Helpers\Grocycode;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class PrintApiController extends BaseApiController
{
	public function PrintShoppingListThermal(Request $request, Response $response, array $args)
	{
		try
		{
			User::checkPermission($request, User::PERMISSION_SHOPPINGLIST);

			$params = $request->getQueryParams();

			$listId = 1;
			if (isset($params['list']))
			{
				$listId = $params['list'];
			}

			$printHeader = true;
			if (isset($params['printHeader']))
			{
				$printHeader = ($params['printHeader'] === 'true');
			}
			$items = $this->getStockService()->GetShoppinglistInPrintableStrings($listId);
			return $this->ApiResponse($response, $this->getPrintService()->printShoppingList($printHeader, $items));
		}
		catch (\Exception $ex)
		{
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}

	public function PrintRecipeThermal(Request $request, Response $response, array $args)
	{
		try
		{
			User::checkPermission($request, User::PERMISSION_RECIPES);

			$params = $request->getQueryParams();
			$recipeId = $params['recipe'];

			$recipe = $this->getDatabase()->recipes()->where('id', $recipeId)->fetch();
			$recipeResolved = $this->getDatabase()->recipes_resolved()->where('recipe_id', $recipeId)->fetch();
			$grocycode = (string)(new Grocycode(Grocycode::RECIPE, $recipeId));

			$title = $recipe->name;
			$servings = $recipe->desired_servings;
			$calories = $recipeResolved ? $recipeResolved->calories : null;
			$costs = $recipeResolved ? $recipeResolved->costs : null;

			$items = $this->getRecipesService()->GetRecipePositionsInPrintableStrings($recipeId);
			$preparation = preg_replace("/\n\s+/", "\n", rtrim(html_entity_decode(strip_tags($recipe->description))));
			return $this->ApiResponse($response, $this->getPrintService()->printRecipe($grocycode, $title, $servings, $calories, $costs, $items, $preparation));
		}
		catch (\Exception $ex)
		{
			return $this->GenericErrorResponse($response, $ex->getMessage());
		}
	}
}
