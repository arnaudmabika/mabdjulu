<?php 
namespace App\Perso;

/**
 * GetRequest
 */
class GetRequest extends CollectionPerso
{
	
	function __construct($items=null)
	{
		parent::__construct(is_array($items) ? $items : $_GET);
	}
}