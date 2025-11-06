<?php
require_once __DIR__ . '/../src/Domain/Model/Gasto.php';
require_once __DIR__ . '/../src/Domain/Model/Documento.php';
require_once __DIR__ . '/../src/Domain/Repository/GastoRepositoryInterface.php';
require_once __DIR__ . '/../src/Infrastructure/Repository/FirebirdGastoRepository.php';
require_once __DIR__ . '/../src/Application/UseCase/ManageGastosUseCase.php';
require_once __DIR__ . '/../src/Adapters/Http/GastoController.php';

use Hexagonal\Adapters\Http\GastoController;
use Hexagonal\Application\UseCase\ManageGastosUseCase;
use Hexagonal\Infrastructure\Repository\FirebirdGastoRepository;

$legacyProxy = dirname(__DIR__, 2) . '/api_gastos_proxy.php?path=';
$repository = new FirebirdGastoRepository($legacyProxy);
$useCase = new ManageGastosUseCase($repository);
$controller = new GastoController($useCase);
$controller->handle();
