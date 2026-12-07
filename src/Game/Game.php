<?php

namespace App\Game;

use App\Characters\Player;
use App\Cube\CubeD4;

class Game
{

  private array $players = [];
  private array $initialTeamSize = [];
  private ?string $currentTeam;
  private int $countTurnPerRound;
  private int $countTeamTurn;
  private ?Player $currentPlayer = null;

  public function checkPlayerCount(array $players): void
  {
    if (count($players) == 0){
      throw new \InvalidArgumentException('Игроков нет');
    }
  }

  public function checkTeamCount(array $players): void{
    $team = [];

    foreach($players as $player){
      $team[] = $player -> getTeam();
    }

    $team = array_values(array_unique($team));

    if (count($team) < 2) {
      throw new \InvalidArgumentException('Нужны 2 команды игроков');
    }
  }

  public function checkTeam(): void
  {
      if($this -> currentTeam == null){
          throw new \RuntimeException('Игра еще не началась!');
      }
  }

  public function countTurn(): void
  {
      $this -> checkTeam();

      $teamSize = $this -> initialTeamSize[$this -> currentTeam];
      if ($teamSize >= 3){
          $this -> countTurnPerRound = 2;
      } else {
          $this -> countTurnPerRound = 1;
      }

      $this -> countTeamTurn = 0;
  }

  public function checkTeamSize($players): void
  {
    foreach($players as $player){
      $team = $player -> getTeam();

      if(!isset($this -> initialTeamSize[$team])){
        $this -> initialTeamSize[$team] = 0;
      }

      $this -> initialTeamSize[$team]++;
    }
  }

  public function rollCube(): string
  {
    do {
      $teamBlue = new CubeD4() -> cubeD4R();
      $teamRed = new CubeD4() -> cubeD4R();
    } while ($teamBlue === $teamRed);

    if ($teamBlue > $teamRed){
      return 'blue';
    } else {
      return 'red';
    }
  }

  public function start(array $players): Player
  {
    $this -> checkPlayerCount($players);
    $this -> checkTeamCount($players);
    $this -> checkTeamSize($players);
    $this -> players = $players;

    $firstTeam = $this -> rollCube();
    $this -> currentTeam = $firstTeam;

    foreach($players as $player){
      if($player -> getTeam() === $firstTeam){
        $this -> currentPlayer = $player;
        $this -> currentPlayer -> startTurn();

        return $this -> currentPlayer;
      }
    }

    throw new \RuntimeException('Игрок первой команды не найден');
  }

  public function getCurrentPlayer(): Player
  {
    if ($this -> currentPlayer === null){
      throw new \RuntimeException('Игра еще не началась');
    }

    return $this -> currentPlayer;
  }
}
