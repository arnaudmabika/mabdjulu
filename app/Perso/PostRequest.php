<?php 
namespace App\Perso;

/**
 * PostRequest
 */
class PostRequest extends CollectionPerso
{
	
	function __construct()
	{
		parent::__construct($_POST);
	}
}