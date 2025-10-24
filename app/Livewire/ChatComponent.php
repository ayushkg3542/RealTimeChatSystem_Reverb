<?php

namespace App\Livewire;

use App\Events\MessageSent;
use App\Events\UnreadMessage;
use App\Events\UserTyping;
use App\Models\Message;
use App\Models\User;
use Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class ChatComponent extends Component
{
    public $user;
    public $message;
    public $senderId;
    public $receiverId;
    public $messages;

    public $sentMessage;
    public function mount($userId)
    {
        $this->dispatch('messages-updated');
        $this->user = $this->getUser($userId);
        $this->senderId = Auth::user()->id;
        $this->receiverId = $userId;

        # fetch messages based on the sender and receiver
        $this->messages = $this->getMessages();
        // dd($messages);

        $this->readAllMessages();
    }

    public function getUser($userId)
    {
        return User::find($userId);

    }

    public function render()
    {
        $this->readAllMessages();
        return view('livewire.chat-component');
    }

    public function getMessages()
    {
        return Message::with(['sender', 'receiver'])
            ->where(function ($query) {
                $query->where('sender_id', $this->senderId)
                    ->where('receiver_id', $this->receiverId);
            })
            ->orWhere(function ($query) {
                $query->where('sender_id', $this->receiverId)
                    ->where('receiver_id', $this->senderId);
            })
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function userTyping()
    {
       broadcast(new UserTyping($this->senderId, $this->receiverId))->toOthers(); 
    }

    public function readAllMessages(){
        Message::where('sender_id', $this->receiverId)
            ->where('receiver_id', $this->senderId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }


    public function sendMessage()
    {
        // dd($this->message);

        $sentMessage = $this->saveMessage();

        $this->messages[] = $sentMessage;

        broadcast(new MessageSent($sentMessage));

        $unreadMessageCount = $this->getUnreadMessagesCount();

        broadcast(new UnreadMessage($this->senderId, $this->receiverId, $unreadMessageCount))->toOthers();

        $this->message = '';

        $this->dispatch('messages-updated');
    }

    public function getUnreadMessagesCount(){
        return Message::where('receiver_id', $this->receiverId)
            ->where('is_read', false)
            ->count();
    }

    #[On('echo-private:chat-channel.{senderId},MessageSent')]
    public function listenMessage($event)
    {
        // dd($event);
        $newMessage = Message::find($event['message']['id'])
            ->load('sender:id,name', 'receiver:id,name');

        $this->messages[] = $newMessage;
    }



    public function saveMessage()
    {
        return Message::create([
            'sender_id' => $this->senderId,
            'receiver_id' => $this->receiverId,
            'message' => $this->message,
            'is_read' => false,
        ]);

    }
}