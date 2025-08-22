<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

trait TraitController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        isset($request->all()['limit']) ? $limit = $request->all()['limit']  : $limit = 15;
        isset($request->all()['order']) ? $order = $request->all()['order']  : $order = null;
        if ($order !== null) {
            $order = explode(',', $order);
        }
        isset($order[0]) ? $order[0] = $order[0] : $order[0] = $this->model->getKeyName() ?? 'id';
        isset($order[1]) ? $order[1] = $order[1] : $order[1] = 'asc';
        isset($request->all()['where']) ? $where = $request->all()['where'] : $where = [];

        isset($request->all()['like']) ? $like = $request->all()['like'] : $like = null;
        if ($like) {
            $like = explode(',', $like);
            $like[1] = '%' . $like[1] . '%';
        }
        $result = $this->model->orderBy($order[0], $order[1])
            ->where(function ($query) use ($like) {
                if ($like) {
                    return $query->where($like[0], 'like', $like[1]);
                }
                return $query;
            })
            ->where($where)
            ->with($this->relationships())
            ->paginate($limit);
        $data = array(
            'status'    => 200,
            'data'      => $result,
            'message'   => 'success',
            'error'     => ''
        );

        return response()->json($data);
    }
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $result = $this->model->create($request->all());
        $data = array(
            'status'    => 200,
            'data'      => $result,
            'message'   => 'success',
            'error'     => ''
        );
        return response()->json($data);
    }
    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $result = $this->model->with($this->relationships())
            ->findOrFail($id);
        $data = array(
            'status'    => 200,
            'data'      => $result,
            'message'   => 'success',
            'error'     => ''
        );
        return response()->json($data);
    }
    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $result = $this->model->findOrFail($id);
        $result->update($request->all());
        $data = array(
            'status'    => 200,
            'data'      => $result,
            'message'   => 'success',
            'error'     => ''
        );
        return response()->json($data);
    }
    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        // return response()->json('deletado');
        $result = $this->model->findOrFail($id);
        $result->delete();
        $data = array(
            'status'    => 200,
            'data'      => $result,
            'message'   => 'success',
            'error'     => ''
        );
        return response()->json($data, 200);
    }
    protected function relationships()
    {
        if (isset($this->relationships)) {
            return $this->relationships;
        }
        return [];
    }
}
