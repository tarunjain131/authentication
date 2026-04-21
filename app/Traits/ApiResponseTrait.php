<?php

namespace App\Traits;

use DB;
use App;

trait ApiResponseTrait
{

    protected function failedResponse($message, $data = [], $status = 422)
    {
        return response()->json(["result" => "0", 'message' => $message, 'data' => $data], $status);
    }

    protected function successResponse($message, $data = [])
    {
        return response()->json(["result" => "1", 'message' => $message, 'data' => $data]);
    }

    protected function successResponsePagination($data = [])
    {
        return response()->json($data);
    }
}
