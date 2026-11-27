<?php

namespace App\Exceptions;

use RuntimeException;

// Operação recusada por uma regra do estoque. A mensagem é mostrada ao usuário.
class RegraDeNegocio extends RuntimeException {}
