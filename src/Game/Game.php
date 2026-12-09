<?php

// 1. Метод завершения хода игрока
// Он должен вызываться после атаки, лечения или способности текущего игрока.
// Его задачи:
// 1. Увеличить countTeamTurn на один.
// 2. Проверить, достигла ли команда лимита ходов.
// 3. Если лимит не достигнут — найти другого живого игрока той же команды.
// 4. Если такой игрок найден — назначить его currentPlayer и запустить ему startTurn().
// 5. Если лимит достигнут или второго игрока нет — передать ход другой команде.
// 2. Необходимо помнить уже сходивших игроков
// Одного countTeamTurn недостаточно. Нужно хранить список персонажей, которые уже сделали ход в текущем ходу команды.
// Иначе при поиске второго игрока можно снова выбрать первого.
// Этот список нужно:
// - очищать при начале хода новой команды;
// - добавлять туда каждого игрока после его действия.
// 3. Метод поиска следующего игрока
// Он должен искать игрока, который:
// - принадлежит currentTeam;
// - жив;
// - ещё не ходил в текущем командном ходу;
// - не является текущим игроком.
// 4. Переход к другой команде
// Если команда завершила свои действия:
// - выбрать другую команду;
// - установить её в currentTeam;
// - вызвать countTurn();
// - очистить список уже сходивших игроков;
// - найти первого живого игрока новой команды;
// - передать ему ход.
// 5. Особый случай
// Если команда изначально имела 3+ игроков, но в живых остался только один, он делает только один ход. Повторно выбирать его нельзя, потому что по условию нужны два разных персонажа.
// После этого реализуй проверку окончания игры: если жива только одна команда, новые ходы больше не назначаются.

namespace App\Game;

use App\Characters\Player;
use App\Cube\CubeD4;

class Game
{

  private array $players = []; // игроки
  private array $initialTeamSize = []; // исходный размер команды
  private ?string $currentTeam = null; // текущая команда
  private int $countTurnPerRound = 1; // количество ходов за раунд
  private int $countTeamTurn = 0; // количество ходов команды
  private ?Player $currentPlayer = null; // текущий игрок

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

  public function checkGameStarted(): void
  {
      if($this -> currentTeam == null){
          throw new \RuntimeException('Игра еще не началась!');
      }
  }

  public function countTurn(): void
  {
      $this -> checkGameStarted();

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
    if($this -> currentTeam != null){
      throw new \RuntimeException('Игра уже началась!');
    }
    $this -> checkPlayerCount($players);
    $this -> checkTeamCount($players);

    $this -> checkTeamSize($players);
    $this -> players = $players;

    $firstTeam = $this -> rollCube();
    $this -> currentTeam = $firstTeam;

    $this -> countTurn();

    foreach($players as $player){
      if($player -> getTeam() === $firstTeam){
        $this -> currentPlayer = $player;
        $this -> currentPlayer -> startTurn();

        return $this -> currentPlayer;
      }
    }

    throw new \RuntimeException('Игрок первой команды не найден');
  }

  public function nextAlivePlayer(array $players)
  {
    foreach($players as $player){
      if($player -> getTeam() !== $this -> currentTeam){
        continue;
      }

      if($player -> getHealth() <= 0){
        continue;
      }

      if($player === $this -> currentPlayer) {
        continue;
      }

      return $player;
    }

    return null;
  }

  public function endTurn()
  {
    $this -> countTeamTurn++;

    if($this -> countTeamTurn < $this -> countTurnPerRound){
      $nextPlayer = $this -> nextAlivePlayer($this -> players);
    }

    if ($nextPlayer != null){
      $this -> currentPlayer = $nextPlayer;
      $this -> currentPlayer -> startTurn();

      return;
    }
  
    $this -> changeTeam();
  }

  public function getCurrentPlayer(): Player
  {
    if ($this -> currentPlayer === null){
      throw new \RuntimeException('Игра еще не началась');
    }

    return $this -> currentPlayer;
  }
}
