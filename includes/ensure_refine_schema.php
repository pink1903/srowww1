<?php
/**
 * Đảm bảo bảng RefineRecipe, RefineRecipeInput và cột Name, SuccessRate (Filter DB).
 */
if (defined('REFINE_SCHEMA_ENSURE_DONE')) return;
try {
	if (!class_exists('ConnectionManager')) {
		require_once __DIR__ . '/../connection_manager.php';
	}
	$db = ConnectionManager::getFilterDB();
	$db->exec("
		IF OBJECT_ID('RefineRecipe','U') IS NULL
		CREATE TABLE RefineRecipe (
			Id INT IDENTITY(1,1) PRIMARY KEY,
			Input1CodeName NVARCHAR(128) NOT NULL,
			Input2CodeName NVARCHAR(128) NOT NULL,
			RequireOptLevel TINYINT NOT NULL DEFAULT 0,
			OutputCodeName NVARCHAR(128) NOT NULL,
			CreatedAt DATETIME DEFAULT GETDATE()
		)
	");
	$db->exec("IF COL_LENGTH('RefineRecipe','Name') IS NULL ALTER TABLE RefineRecipe ADD Name NVARCHAR(200) NULL");
	$db->exec("IF COL_LENGTH('RefineRecipe','SuccessRate') IS NULL ALTER TABLE RefineRecipe ADD SuccessRate TINYINT NOT NULL DEFAULT 100");
	$db->exec("
		IF OBJECT_ID('RefineRecipeInput','U') IS NULL
		CREATE TABLE RefineRecipeInput (
			Id INT IDENTITY(1,1) PRIMARY KEY,
			RecipeId INT NOT NULL,
			SlotIndex INT NOT NULL,
			CodeName NVARCHAR(128) NOT NULL,
			Quantity INT NOT NULL DEFAULT 1,
			RequireOptLevel TINYINT NOT NULL DEFAULT 0
		)
	");
} catch (Exception $e) { }
define('REFINE_SCHEMA_ENSURE_DONE', true);
