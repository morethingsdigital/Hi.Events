import {publicApi} from "./public-client";
import {
    Attendee,
    AttendeeDetailPublic,
    CheckInList,
    CheckInListStats,
    GenericDataResponse,
    GenericPaginatedResponse,
    IdParam, PublicCheckIn,
    QueryFilters,
} from "../types";
import {queryParamsHelper} from "../utilites/queryParamsHelper";
import axios from "axios";

// EMAH: mirror every public check-in and check-out to the external visitor counter.
// A failing counter is only logged and never blocks the check-in.
const VISITOR_COUNTER_API_URL = 'https://visitors.emahevents.de/api';

const notifyVisitorCounter = async (endpoint: 'checkin' | 'checkout', payload: object) => {
    await axios.post(`${VISITOR_COUNTER_API_URL}/${endpoint}`, payload).catch((error) => {
        console.warn('Check-in counter API failed', error);
    });
};

export const publicCheckInClient = {
    getCheckInList: async (checkInListShortId: IdParam) => {
        const response = await publicApi.get<GenericDataResponse<CheckInList>>(`/check-in-lists/${checkInListShortId}`);
        return response.data;
    },
    getCheckInListStats: async (checkInListShortId: IdParam, eventOccurrenceId?: number | null) => {
        const qs = eventOccurrenceId ? `?event_occurrence_id=${eventOccurrenceId}` : '';
        const response = await publicApi.get<GenericDataResponse<CheckInListStats>>(`/check-in-lists/${checkInListShortId}/stats${qs}`);
        return response.data;
    },
    getCheckInListAttendees: async (checkInListShortId: IdParam, pagination: QueryFilters) => {
        const response = await publicApi.get<GenericPaginatedResponse<Attendee>>(`/check-in-lists/${checkInListShortId}/attendees` + queryParamsHelper.buildQueryString(pagination));
        return response.data;
    },
    getCheckInListAttendee: async (checkInListShortId: IdParam, attendeePublicId: IdParam) => {
        const response = await publicApi.get<GenericDataResponse<Attendee>>(`/check-in-lists/${checkInListShortId}/attendees/${attendeePublicId}`);
        return response.data;
    },
    getCheckInListAttendeeDetail: async (checkInListShortId: IdParam, attendeePublicId: IdParam) => {
        const response = await publicApi.get<GenericDataResponse<AttendeeDetailPublic>>(`/check-in-lists/${checkInListShortId}/attendees/${attendeePublicId}/detail`);
        return response.data;
    },
    createCheckIn: async (checkInListShortId: IdParam, attendeePublicId: IdParam, action: 'check-in' | 'check-in-and-mark-order-as-paid') => {
        const response = await publicApi.post<GenericDataResponse<PublicCheckIn[]>>(`/check-in-lists/${checkInListShortId}/check-ins`, {
            "attendees": [
                {
                    "public_id": attendeePublicId,
                    "action": action
                }
            ]
        });

        await notifyVisitorCounter('checkin', {
            attendee_public_ids: [attendeePublicId],
            // The counter was built against the pre-v2 payload, where product_id was called ticket_id
            checkin_data: response.data.data?.map((checkIn) => ({...checkIn, ticket_id: checkIn.product_id})),
        });

        return response.data;
    },
    deleteCheckIn: async (checkInListShortId: IdParam, checkInShortId: IdParam) => {
        const response = await publicApi.delete<GenericDataResponse<PublicCheckIn>>(`/check-in-lists/${checkInListShortId}/check-ins/${checkInShortId}`);

        await notifyVisitorCounter('checkout', {checkInShortId});

        return response.data;
    },
};
