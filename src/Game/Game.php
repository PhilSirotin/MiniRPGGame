<?php

namespace App;

use App\Characters\Player;
use App\Cube\CubeD4;

class Game extends Player
{
  public function checkPlayerCount(array $players): void
  {
    if (count($players) == 0){
      throw new \InvalidArgumentException('Игроков нет');
    }
  }
}
